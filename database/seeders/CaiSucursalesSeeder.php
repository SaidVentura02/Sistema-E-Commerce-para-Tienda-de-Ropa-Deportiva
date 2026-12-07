<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CaiSucursalesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            foreach ([90001 => '002', 90002 => '003'] as $tienda_id => $punto) {
                if (!DB::table('tiendas')->where('id', $tienda_id)->exists()) continue;
                if (DB::table('cai_rangos')->where('tienda_id', $tienda_id)->exists()) continue;

                DB::table('cai_rangos')->insert([
                    'tienda_id' => $tienda_id,
                    'cai' => 'DEMO-SPORT-CENTER-' . $punto,
                    'punto_emision' => $punto,
                    'tipo_documento' => '01',
                    'rango_inicial' => 1,
                    'rango_final' => 500,
                    'numero_actual' => 0,
                    'fecha_limite_emision' => now()->addYear()->toDateString(),
                    'activo' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }, 3);

        $this->command->info('Rangos de facturacion registrados.');
    }
}
