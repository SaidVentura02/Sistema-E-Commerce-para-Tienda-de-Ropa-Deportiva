<?php

namespace Database\Seeders;

use App\Models\ImagenProducto;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class ImagenProductoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Producto::all() as $producto) {
            ImagenProducto::updateOrCreate(
                ['producto_id' => $producto->id, 'es_principal' => true],
                ['ruta' => 'img/productos/' . $producto->slug . '.jpg', 'orden' => 1]
            );
        }
    }
}