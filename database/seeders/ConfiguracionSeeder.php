<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Configuracion;
use Illuminate\Database\Seeder;

class ConfiguracionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Configuracion::firstOrCreate(
            ['clave' => 'stock_minimo'],
            ['valor' => '3', 'descripcion' => 'Umbral general de alerta de existencias por variante']
        );
    }
}
