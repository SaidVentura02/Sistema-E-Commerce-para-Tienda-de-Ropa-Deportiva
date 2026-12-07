<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Models\CaiRango;
use App\Models\Factura;
use App\Models\FacturaDetalle;

class FacturacionSarSeeder extends Seeder
{
    public function run(): void
    {
        $tiendaId = DB::table('tiendas')->value('id');
        if (!$tiendaId) {
            return;
        }

        // 1. Asegurar tasa de impuesto ISV 15% (requerida por chk_facturas_numerada)
        $tasaId = DB::table('tasas_impuesto')->value('id');
        if (!$tasaId) {
            $cols = Schema::getColumnListing('tasas_impuesto');
            $data = ['created_at' => now(), 'updated_at' => now()];
            if (in_array('nombre', $cols)) $data['nombre'] = 'ISV 15%';
            if (in_array('descripcion', $cols)) $data['descripcion'] = 'Impuesto Sobre Ventas 15%';
            if (in_array('codigo', $cols)) $data['codigo'] = 'ISV15';
            if (in_array('porcentaje', $cols)) $data['porcentaje'] = 15.00;
            if (in_array('tasa', $cols)) $data['tasa'] = 0.15;
            if (in_array('vigente_desde', $cols)) $data['vigente_desde'] = '2020-01-01';
            if (in_array('activo', $cols)) $data['activo'] = true;
            $tasaId = DB::table('tasas_impuesto')->insertGetId($data);
        }

        // 2. Crear Rango CAI autorizado (cumpliendo chk_cai_rango, chk_cai_numero_actual y chk_cai_codigos)
        $caiRango = CaiRango::firstOrCreate(
            ['cai' => '35A9B2-88C410-4E7791-9D2014-6F83A1-B4'],
            [
                'tienda_id' => $tiendaId,
                'punto_emision' => '001',
                'tipo_documento' => '01',
                'rango_inicial' => 1,
                'rango_final' => 500,
                'numero_actual' => 25,
                'fecha_limite_emision' => now()->addMonths(6)->toDateString(),
                'activo' => true,
            ]
        );

        // 3. Asegurar usuario cliente base por si se necesitan pedidos de prueba
        $usuarioId = DB::table('users')->value('id');
        if (!$usuarioId) {
            $userCols = Schema::getColumnListing('users');
            $userData = [
                'name' => 'Cliente Demo SAR',
                'email' => 'cliente.sar@sportcenter.hn',
                'password' => Hash::make('Password123!'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (in_array('role_id', $userCols) || in_array('rol_id', $userCols)) {
                $rolCols = Schema::getColumnListing('roles');
                $rolData = ['created_at' => now(), 'updated_at' => now()];
                if (in_array('nombre', $rolCols)) $rolData['nombre'] = 'Cliente';
                if (in_array('name', $rolCols)) $rolData['name'] = 'Cliente';
                if (in_array('slug', $rolCols)) $rolData['slug'] = 'cliente';

                $rolId = DB::table('roles')->value('id') ?? DB::table('roles')->insertGetId($rolData);

                if (in_array('role_id', $userCols)) $userData['role_id'] = $rolId;
                if (in_array('rol_id', $userCols)) $userData['rol_id'] = $rolId;
            }
            $usuarioId = DB::table('users')->insertGetId($userData);
        }

        $pedidosDisponibles = DB::table('pedidos')
            ->whereNotIn('id', DB::table('facturas')->pluck('pedido_id'))
            ->pluck('id')
            ->toArray();

        $pedidoCols = Schema::getColumnListing('pedidos');

        // 4. Generar 25 facturas válidas (cumpliendo chk_facturas_total y unique pedido_id)
        for ($i = 1; $i <= 25; $i++) {
            if (Factura::where('cai_rango_id', $caiRango->id)->where('correlativo', $i)->exists()) {
                continue;
            }

            $subtotal = round(1200 + ($i * 150), 2);
            $descuentos = 0.00;
            $isv = round(($subtotal - $descuentos) * 0.15, 2);
            $total = round($subtotal - $descuentos + $isv, 2);

            // Tomar un pedido libre o crear uno compatible con create_pedidos_table.php
            $pedidoId = array_shift($pedidosDisponibles);
            if (!$pedidoId) {
                $pedidoId = DB::table('pedidos')->insertGetId([
                    'user_id' => $usuarioId,
                    'tienda_id' => $tiendaId,
                    'direccion_id' => null,
                    'numero_pedido' => 'PED-SAR-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                    'tipo_entrega' => 'RETIRO_TIENDA',
                    'estado' => 'ENTREGADO',
                    'costo_envio' => 0.00,
                    'fecha_pedido' => now()->subDays(26 - $i),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $factura = Factura::create([
                'pedido_id' => $pedidoId,
                'cai_rango_id' => $caiRango->id,
                'correlativo' => $i,
                'fecha_emision' => now()->subDays(26 - $i),
                'rtn_cliente' => $i % 3 === 0 ? '08011999' . str_pad((string) $i, 6, '0', STR_PAD_LEFT) : null,
                'nombre_cliente' => $i % 3 === 0 ? "Cliente Deportivo #{$i}" : 'CONSUMIDOR FINAL',
                'tasa_impuesto_id' => $tasaId,
                'subtotal' => $subtotal,
                'descuentos' => $descuentos,
                'isv' => $isv,
                'total' => $total,
                'estado' => 'EMITIDA',
            ]);

            FacturaDetalle::create([
                'factura_id' => $factura->id,
                'variante_id' => DB::table('variantes_productos')->inRandomOrder()->value('id'),
                'descripcion' => "Equipamiento Deportivo Sport Center #{$i}",
                'cantidad' => 1,
                'precio_unitario' => $subtotal,
                'descuento' => 0.00,
            ]);
        }
    }
}