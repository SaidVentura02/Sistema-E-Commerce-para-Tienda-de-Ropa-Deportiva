<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Said: aquí van RolSeeder y UserSeeder, antes de estos.
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            TiendaSeeder::class,
            MarcaSeeder::class,
            CategoriaSeeder::class,
            DisciplinaSeeder::class,
            ProductoSeeder::class,
            ImagenProductoSeeder::class,
            FacturacionSarSeeder::class,
        ]);
    }
}