<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('tiendas')->count() === 0) {
            DB::table('tiendas')->insert([
                'nombre' => 'Sport Center Tegucigalpa',
                'rtn' => '08019024123456',
                'codigo_establecimiento' => '000',
                'direccion' => 'Blvd. Morazán, Tegucigalpa',
                'telefono' => '2232-0000',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->call([
            FacturacionSarSeeder::class,
        ]);
    }
}