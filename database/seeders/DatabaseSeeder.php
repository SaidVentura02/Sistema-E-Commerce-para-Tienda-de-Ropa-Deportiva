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
            DepartamentoSeeder::class,
            MunicipioSeeder::class, 
            UserSeeder::class,
            TiendaSeeder::class,
            MarcaSeeder::class,
            CategoriaSeeder::class,
            DisciplinaSeeder::class,
            //tallas y colores
            TallaSeeder::class,
            ColorSeeder::class,
            //productos
            ProductoSeeder::class,
            ImagenProductoSeeder::class,
            ProveedorSeeder::class,
            // Variantes
            VarianteProductoSeeder::class,
             // Facturacion
            FacturacionSarSeeder::class,
            // Apartados e inventario
            ApartadoSeeder::class,
            MovimientoInventarioSeeder::class,
            // Carritos, pedidos y pagos

            //stock mimimo configuracions
            ConfiguracionSeeder::class,
        ]);
    }
}