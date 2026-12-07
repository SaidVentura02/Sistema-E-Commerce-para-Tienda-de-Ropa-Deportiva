<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Models\Talla;
use App\Models\Color;
use App\Models\VarianteProducto;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class VarianteProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productos = Producto::with('categoria')->get();

        foreach ($productos as $producto) {

            $categoria = $producto->categoria->nombre;

            if ($categoria == 'Calzado') {

                $tipo = 'Calzado';

                if ($producto->genero == 'Mujer') {
                    $tallas = ['35', '36', '37', '38', '39'];
                } else {
                    $tallas = ['39', '40', '41', '42', '43'];
                }

                $colores = ['Negro', 'Blanco'];

            } elseif ($categoria == 'Gorras') {

                $tipo = 'Accesorios';
                $tallas = ['Unica'];
                $colores = ['Negro', 'Blanco', 'Rojo'];

            } elseif ($categoria == 'Mochilas') {

                $tipo = 'Accesorios';
                $tallas = ['Unica'];
                $colores = ['Negro', 'Azul marino', 'Gris'];

            } elseif ($categoria == 'Accesorios') {

                $tipo = 'Accesorios';
                $tallas = ['Unica'];
                $colores = ['Blanco', 'Amarillo', 'Naranja'];

            } elseif ($categoria == 'Medias') {

                $tipo = 'Accesorios';
                $tallas = ['S', 'M', 'L'];
                $colores = ['Negro', 'Blanco'];

            } elseif ($categoria == 'Leggings') {

                $tipo = 'Ropa';
                $tallas = ['S', 'M', 'L'];
                $colores = ['Negro', 'Gris oscuro'];

            } else {

                $tipo = 'Ropa';
                $tallas = ['S', 'M', 'L', 'XL'];
                $colores = ['Negro', 'Azul marino'];

            }

            foreach ($tallas as $nombreTalla) {

                $talla = Talla::where('nombre', $nombreTalla)
                    ->where('tipo', $tipo)
                    ->firstOrFail();

                foreach ($colores as $nombreColor) {

                    $color = Color::where('nombre', $nombreColor)
                        ->firstOrFail();

                    $sku = 'SC-' . $producto->id
                        . '-' . $talla->id
                        . '-' . $color->id;

                    VarianteProducto::updateOrCreate(
                        [
                            'producto_id' => $producto->id,
                            'talla_id' => $talla->id,
                            'color_id' => $color->id,
                        ],
                        [
                            'sku' => $sku,
                            'codigo_barras' => null,
                            'stock' => rand(0, 50),
                            'activo' => true,
                        ]
                    );
                }
            }
        }
    }
}
