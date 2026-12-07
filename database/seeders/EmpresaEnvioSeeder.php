<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmpresaEnvioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $empresas = [
            ['nombre' => 'PedidosYa Envíos', 'prefijo_guia' => 'PEDYA'],
            ['nombre' => 'Sompopo', 'prefijo_guia' => 'SOM'],
            ['nombre' => 'Forza Delivery', 'prefijo_guia' => 'FZA'],
            ['nombre' => 'C807 Xpress', 'prefijo_guia' => 'C807']
        ];

        foreach ($empresas as $empresa) {
            if (!DB::table('empresas_envio')->where('prefijo_guia', $empresa['prefijo_guia'])->exists()) {
                DB::table('empresas_envio')->insert($empresa + ['numero_actual_guia' => 0, 'activa' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
