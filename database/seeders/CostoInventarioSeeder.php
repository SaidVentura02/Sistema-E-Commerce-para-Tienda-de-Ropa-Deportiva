<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CostoInventarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $actualizados = DB::transaction(function () {
            $costos = DB::table('proveedores_productos')->where('activo', true)->whereNotNull('costo_referencia')->where('costo_referencia', '>', 0)->groupBy('producto_id')->selectRaw('producto_id, ROUND(AVG(costo_referencia), 4) as costo');

            $registros = DB::table('inventarios as i')->join('variantes_productos as v', 'v.id', '=', 'i.variante_id')->leftJoinSub($costos, 'c', 'c.producto_id', '=', 'v.producto_id')->where('i.stock', '>', 0)->where('i.costo_promedio', 0)->get(['i.id', 'i.stock', 'c.costo']);

            if ($registros->contains(fn($r) => $r->costo === null)) {
                throw new RuntimeException('Existen unidades de inventario sin costo de referencia.');
            }

            $actualizados = 0;

            foreach ($registros as $registro) {
                $actualizados += DB::table('inventarios')->where('id', $registro->id)->where('costo_promedio', 0)->update([
                    'costo_promedio' => $registro->costo,
                    'updated_at' => now()
                ]);
            }

            return $actualizados;
        }, 3);

        $this->command->info('Registros de inventario valorados: ' . $actualizados);
    }
}
