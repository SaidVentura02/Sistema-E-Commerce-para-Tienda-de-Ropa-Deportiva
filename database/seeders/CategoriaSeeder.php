<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Camisetas' => 'Camisetas y tops de entrenamiento',
            'Shorts' => 'Shorts y pantalonetas deportivas',
            'Pantalones' => 'Pantalones y joggers',
            'Leggings' => 'Leggings y mallas',
            'Sudaderas' => 'Sudaderas con y sin capucha',
            'Chaquetas' => 'Chaquetas y cortavientos',
            'Calzado' => 'Zapatillas, tenis y tacos',
            'Medias' => 'Medias deportivas',
            'Gorras' => 'Gorras y accesorios para la cabeza',
            'Mochilas' => 'Mochilas y bolsos deportivos',
            'Ropa de compresión' => 'Prendas ajustadas de alto rendimiento',
            'Accesorios' => 'Balones, bandas y otros accesorios',
            'Polos' => 'Polos deportivos para uso diario',
            'Tops deportivos' => 'Tops y brasieres deportivos',
            'Ropa interior deportiva' => 'Ropa interior de secado rápido',
            'Trajes de baño' => 'Trajes de baño y bañadores deportivos',
            'Guantes' => 'Guantes de entrenamiento y de portero',
            'Protecciones' => 'Canilleras, rodilleras y coderas',
            'Toallas' => 'Toallas deportivas de microfibra',
            'Botellas y termos' => 'Botellas y termos para entrenar',
        ];

        foreach ($categorias as $nombre => $descripcion) {
            Categoria::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }
    }
}