<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditarRubrica extends Command
{
    protected $signature = 'sportcenter:auditar-rubrica';
    protected $description = 'Auditoria de solo lectura del esquema y cantidades de registros';

    public function handle(): int
    {
        $tablas = ['roles','users','clientes','direcciones','tiendas','marcas','categorias','disciplinas','tallas','colores','productos','imagenes_producto','variantes_productos','inventarios','apartados','carritos','carrito_items','pedidos','pedidos_detalles','pagos','envios','envio_seguimientos','facturas','factura_detalles','cai_rangos','proveedores','compras','compra_detalles','movimientos_inventario','galeria_binarios'];
        $filas = [];
        foreach ($tablas as $tabla) {
            if (!Schema::hasTable($tabla)) { $filas[] = [$tabla,'FALTA','']; continue; }
            $n = DB::table($tabla)->count();
            $filas[] = [$tabla,$n,$n>=20 && $n<=30 ? '20–30' : 'Revisar si aplica'];
        }
        $this->table(['Tabla','Registros','Referencia de seeders'],$filas);
        $this->warn('Las cantidades no prueban integridad ni justifican poblar catálogos fijos con datos ficticios. No se modificó la BD.');
        return self::SUCCESS;
    }
}
