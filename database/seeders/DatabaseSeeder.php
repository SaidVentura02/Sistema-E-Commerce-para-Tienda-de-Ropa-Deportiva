<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Said: aquí van RolSeeder y UserSeeder, antes de estos.
        $this->call([
            TiendaSeeder::class,
            MarcaSeeder::class,
            CategoriaSeeder::class,
            DisciplinaSeeder::class,
            ProductoSeeder::class,
            ImagenProductoSeeder::class,
        ]);
    }
}