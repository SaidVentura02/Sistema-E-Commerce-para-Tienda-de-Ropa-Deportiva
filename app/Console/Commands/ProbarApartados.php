<?php

namespace App\Console\Commands;

use App\Models\Apartado;
use App\Models\Inventario;
use App\Models\User;
use App\Services\ApartadoService;
use App\Services\InventarioService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProbarApartados extends Command
{
    protected $signature = 'sportcenter:probar-apartados {--confirmar-bd-pruebas}';
    protected $description = 'Prueba de reservas en transaccion revertida, solo en MySQL local de pruebas';

    public function handle(ApartadoService $apartados, InventarioService $inventario): int
    {
        $conexion = config('database.default');
        $cfg = config('database.connections.'.$conexion);
        if (!$this->option('confirmar-bd-pruebas') || !app()->environment('testing') || ($cfg['driver']??null)!=='mysql'
            || !in_array($cfg['host']??null,['127.0.0.1','localhost'],true)
            || ($cfg['database']??null)!=='sportcenter_pruebas' || !empty($cfg['url'])) {
            $this->error('Protección: solo APP_ENV=testing, MySQL local y base sportcenter_pruebas, con confirmación.');
            return self::FAILURE;
        }
        $clientes = User::where('activo',true)->whereHas('role',fn($q)=>$q->where('nombre','Cliente'))->take(2)->pluck('id');
        $fila = Inventario::where('stock','>=',2)->whereHas('tienda',fn($q)=>$q->where('activa',true))
            ->whereHas('variante',fn($q)=>$q->where('activo',true)->whereHas('producto',fn($p)=>$p->where('activo',true)))->first();
        if($clientes->count()<2 || !$fila) { $this->error('Se necesitan dos clientes activos y una variante con dos unidades físicas.'); return self::FAILURE; }
        DB::beginTransaction();
        try {
            $v=(int)$fila->variante_id; $t=(int)$fila->tienda_id; $u=(int)$clientes[0]; $otro=(int)$clientes[1];
            $libre=$inventario->stockDisponible($v,$t);
            if($libre<1 || $libre>9999) throw new RuntimeException('La variante elegida no tiene stock libre.');
            $r=$apartados->reservar($u,$t,$v,$libre);
            if($inventario->stockDisponible($v,$t)!==0) throw new RuntimeException('No se excluyó el apartado del stock libre.');
            try { $apartados->reservar($otro,$t,$v,1); throw new RuntimeException('Se permitió reservar existencias ajenas.'); }
            catch(ValidationException) { $this->info('OK: otro cliente no puede apartar unidades reservadas.'); }
            $fisico=(int)Inventario::where('variante_id',$v)->where('tienda_id',$t)->value('stock');
            if($fisico!==(int)$fila->stock) throw new RuntimeException('La reserva alteró stock físico.');
            $apartados->cancelar($u,$r->id);
            if($inventario->stockDisponible($v,$t)!==$libre) throw new RuntimeException('No se liberó la reserva cancelada.');
            $r2=$apartados->reservar($u,$t,$v,1);
            // Simular una reserva ya vencida sin esperar 48 horas; datos se revierten.
            Apartado::whereKey($r2->id)->update(['fecha_apartado'=>now()->subHours(49),'fecha_expiracion'=>now()->subHour()]);
            if($inventario->stockDisponible($v,$t)!==$libre) throw new RuntimeException('El apartado vencido sigue afectando disponibilidad.');
            $apartados->expirar();
            if(Apartado::findOrFail($r2->id)->estado!=='EXPIRADO') throw new RuntimeException('El comando no marcó el vencimiento.');
            $r3=$apartados->reservar($u,$t,$v,1);
            $inventario->descontarStock($v,1,$u,$t,'PRUEBA-APARTADO');
            if((int)Inventario::where('variante_id',$v)->where('tienda_id',$t)->value('stock')!==$fisico-1) throw new RuntimeException('El stock físico no se descontó exactamente una vez.');
            if(Apartado::findOrFail($r3->id)->estado!=='COMPRADO') throw new RuntimeException('No se consumió la reserva en la venta.');
            $this->info('OK: reserva, rechazo, cancelación, expiración y consumo de reserva en venta.');
            return self::SUCCESS;
        } catch(\Throwable $e) {
            $this->error($e->getMessage()); return self::FAILURE;
        } finally { DB::rollBack(); $this->info('Transacción de pruebas revertida.'); }
    }
}
