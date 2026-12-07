<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TiendaSeeder extends Seeder
{
    public function run(): void
    {
        $tiendas = [
            [
                'nombre' => 'Sport Center Tegucigalpa',
                'razon_social' => 'Sport Center S. de R.L.',
                'rtn' => '08011999000011',
                'codigo_establecimiento' => '001',
                'direccion' => 'Boulevard Morazán, Tegucigalpa',
                'telefono' => '2220-1000',
                'correo' => 'tegucigalpa@sportcenter.hn',
            ],
            [
                'nombre' => 'Sport Center San Pedro Sula',
                'razon_social' => 'Sport Center S. de R.L.',
                'rtn' => '05011999000022',
                'codigo_establecimiento' => '002',
                'direccion' => 'Zona comercial, San Pedro Sula',
                'telefono' => '2550-2000',
                'correo' => 'sanpedro@sportcenter.hn',
            ],
        ];

        foreach ($tiendas as $tienda) {
            DB::table('tiendas')->updateOrInsert(
                ['rtn' => $tienda['rtn']],
                $tienda + ['activa' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}