<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Compra;
use App\Models\CuentaBancaria;
use App\Models\MovimientoFinanciero;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompraHistoricaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $resultado = DB::transaction(function () {
            $cuenta = CuentaBancaria::where('numero_cuenta', 'SIM-SC-000001')->lockForUpdate()->firstOrFail();

            if (Compra::where('historica', true)->exists()) {
                throw new RuntimeException('Ya existen compras históricas. No se generaron registros adicionales.');
            }

            $apertura = MovimientoFinanciero::where('cuenta_bancaria_id', $cuenta->id)->where('tipo', MovimientoFinanciero::APERTURA)->firstOrFail();
            $fecha = $apertura->fecha_movimiento->copy()->subDay();

            //verificacion del inventario antes de generar el historial
            if ((int) DB::table('inventarios')->sum('stock') !== 5805 || DB::table('movimientos_inventario')->count() !== 814) {
                throw new RuntimeException('El inventario cambió desde la valoración inicial. Revisa los movimientos antes de continuar.');
            }

            $entradas = DB::table('movimientos_inventario')->where('tipo', 'COMPRA')->whereNotNull('compra_detalle_id')->groupBy('variante_id', 'tienda_id')->selectRaw('variante_id, tienda_id, SUM(cantidad) as cantidad');

            $inventarios = DB::table('inventarios as i')
                ->join('variantes_productos as v', 'v.id', '=', 'i.variante_id')
                ->leftJoinSub($entradas, 'e', fn($join) => $join->on('e.variante_id', '=', 'i.variante_id')->on('e.tienda_id', '=', 'i.tienda_id'))
                ->selectRaw('i.variante_id, i.tienda_id, v.producto_id, i.stock - COALESCE(e.cantidad, 0) as cantidad')
                ->get();

            if ($inventarios->contains(fn($i) => $i->cantidad < 0)) {
                throw new RuntimeException('No se pudo reconstruir el inventario inicial.');
            }

            $inventarios = $inventarios->filter(fn($i) => $i->cantidad > 0);

            if ((int) $inventarios->sum('cantidad') !== 5785) {
                throw new RuntimeException('Las unidades históricas no coinciden con el inventario inicial.');
            }

            //proveedores y costos originales de referencia
            $proveedores = DB::table('proveedores_productos as pp')
                ->join('proveedores as p', 'p.id', '=', 'pp.proveedor_id')
                ->where('pp.activo', true)->where('p.activo', true)->where('pp.costo_referencia', '>', 0)
                ->get(['pp.producto_id', 'pp.proveedor_id', 'pp.costo_referencia'])
                ->groupBy('producto_id');

            $grupos = [];
            $totalCentavos = 0;

            foreach ($inventarios as $inventario) {
                $opciones = $proveedores->get($inventario->producto_id);

                if (!$opciones || $opciones->count() !== 1) {
                    throw new RuntimeException('No existe un proveedor de referencia único para el producto #' . $inventario->producto_id);
                }

                $proveedor = $opciones->first();
                $cantidad = (int) $inventario->cantidad;
                $costo = (string) $proveedor->costo_referencia;
                $partes = explode('.', $costo, 2);
                $centavos = ((int) $partes[0] * 100) + (int) str_pad($partes[1] ?? '', 2, '0');
                $importe = $cantidad * $centavos;
                $clave = $proveedor->proveedor_id . '-' . $inventario->tienda_id;

                if (!isset($grupos[$clave])) {
                    $grupos[$clave] = ['proveedor_id' => $proveedor->proveedor_id, 'tienda_id' => $inventario->tienda_id, 'subtotal' => 0, 'detalles' => []];
                }

                $grupos[$clave]['subtotal'] += $importe;
                $grupos[$clave]['detalles'][] = [
                    'variante_id' => $inventario->variante_id,
                    'cantidad' => $cantidad,
                    'costo_unitario' => $costo,
                    'descuento' => '0.00',
                    'tasa_impuesto' => '0.00',
                    'impuesto' => '0.00'
                ];

                $totalCentavos += $importe;
            }

            if ($totalCentavos !== 761426250) {
                throw new RuntimeException('El costo histórico no coincide con la valoración inicial de L 7,614,262.50.');
            }

            $detallesRegistrados = 0;

            foreach ($grupos as $clave => $grupo) {
                $subtotal = $this->decimal($grupo['subtotal']);

                $compra = Compra::create([
                    'proveedor_id' => $grupo['proveedor_id'],
                    'tienda_id' => $grupo['tienda_id'],
                    'user_id' => 30001,
                    'numero_factura_proveedor' => 'HIST-' . $clave,
                    'fecha_compra' => $fecha->toDateString(),
                    'estado' => Compra::RECIBIDA,
                    'subtotal' => $subtotal,
                    'descuento' => '0.00',
                    'impuesto' => '0.00',
                    'total' => $subtotal,
                    'estado_pago' => Compra::PAGO_APROBADO,
                    'historica' => true,
                    'observaciones' => 'Registro de apertura de inventario. Valoración mediante costos de referencia. No corresponde a una factura original ni genera cargos bancarios o entradas adicionales.'
                ]);

                $compra->detalles()->createMany($grupo['detalles']);
                $detallesRegistrados += count($grupo['detalles']);
            }

            return [
                'compras' => count($grupos),
                'detalles' => $detallesRegistrados,
                'unidades' => 5785,
                'total' => $this->decimal($totalCentavos)
            ];
        }, 3);

        $this->command->info('Compras históricas registradas: ' . $resultado['compras']);
        $this->command->info('Detalles registrados: ' . $resultado['detalles']);
        $this->command->info('Unidades documentadas: ' . $resultado['unidades']);
        $this->command->info('Valor del inventario inicial: L ' . $resultado['total']);
    }

    private function decimal(int $centavos): string
    {
        return intdiv($centavos, 100) . '.' . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }
}
