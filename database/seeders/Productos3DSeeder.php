<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Color;
use App\Models\Disciplina;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Talla;
use App\Models\Tienda;
use App\Models\VarianteProducto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Productos3DSeeder extends Seeder
{
    public function run(): void
    {
        $tienda = Tienda::first() ?? Tienda::create([
            'nombre' => 'Sport Center Principal',
            'activa' => true,
        ]);

        // Asegurar talla y color base para que el botón "Agregar al carrito" funcione
        $tallaUnica = Talla::firstOrCreate(['nombre' => 'Única'], ['orden' => 1]);
        $tallaM     = Talla::firstOrCreate(['nombre' => 'M'], ['orden' => 2]);
        $talla42    = Talla::firstOrCreate(['nombre' => '42'], ['orden' => 3]);
        $colorBase  = Color::firstOrCreate(['nombre' => 'Original'], ['codigo_hex' => '#111111']);

        $catalogo = [
            [
                'nombre'       => 'Adidas Ozweego',
                'marca'        => 'Adidas',
                'categoria'    => 'Calzado',
                'disciplina'   => 'Lifestyle',
                'genero'       => 'Unisex',
                'precio'       => 2890.00,
                'precio_oferta'=> null,
                'destacado'    => true,
                'descripcion'  => 'Zapatillas Adidas Ozweego con amortiguación Adiprene y diseño retro-futurista de malla y gamuza.',
                'img_prefix'   => 'adidas_ozweego',
                'glb'          => 'adidas_ozweego.glb',
                'talla'        => $talla42,
            ],
            [
                'nombre'       => 'Adidas Teamgeist Germany 2006 Match Ball',
                'marca'        => 'Adidas',
                'categoria'    => 'Accesorios',
                'disciplina'   => 'Fútbol',
                'genero'       => 'Unisex',
                'precio'       => 1950.00,
                'precio_oferta'=> 1690.00,
                'destacado'    => true,
                'descripcion'  => 'Balón oficial conmemorativo Adidas Teamgeist del Mundial Alemania 2006 con paneles termosellados.',
                'img_prefix'   => 'adidas_teamgeist_ball_germany_2006_match_ball',
                'glb'          => 'adidas_teamgeist_ball_germany_2006_match_ball.glb',
                'talla'        => $tallaUnica,
            ],
            [
                'nombre'       => 'Nike Air Zoom Pegasus 36',
                'marca'        => 'Nike',
                'categoria'    => 'Calzado',
                'disciplina'   => 'Running',
                'genero'       => 'Hombre',
                'precio'       => 2650.00,
                'precio_oferta'=> null,
                'destacado'    => true,
                'descripcion'  => 'Tenis de running Nike Air Zoom Pegasus 36 con unidad Zoom Air de longitud completa y malla transpirable.',
                'img_prefix'   => 'nike_air_zoom_pegasus_36',
                'glb'          => 'nike_air_zoom_pegasus_36.glb',
                'talla'        => $talla42,
            ],
            [
                'nombre'       => "Nike Blazer Mid '77 Vintage White",
                'marca'        => 'Nike',
                'categoria'    => 'Calzado',
                'disciplina'   => 'Basketball',
                'genero'       => 'Unisex',
                'precio'       => 2490.00,
                'precio_oferta'=> 2190.00,
                'destacado'    => true,
                'descripcion'  => "Zapatillas clásicas de corte medio Nike Blazer Mid '77 Vintage en cuero blanco con Swoosh azul.",
                'img_prefix'   => "Nike_Blazer Mid '77 Vintage Trainers",
                'glb'          => "Nike_Blazer Mid '77 Vintage Trainers White.glb",
                'talla'        => $talla42,
            ],
            [
                'nombre'       => 'Nike TC 7900 Sail',
                'marca'        => 'Nike',
                'categoria'    => 'Calzado',
                'disciplina'   => 'Lifestyle',
                'genero'       => 'Mujer',
                'precio'       => 2790.00,
                'precio_oferta'=> null,
                'destacado'    => true,
                'descripcion'  => 'Zapatillas Nike TC 7900 en tono Sail con entresuela gruesa de espuma suave y detalles reflectantes.',
                'img_prefix'   => 'nike_tc_7900_sail',
                'glb'          => 'nike_tc_7900_sail.glb',
                'talla'        => $talla42,
            ],
            [
                'nombre'       => 'Nike Tech Fleece Full-Zip Hoodie',
                'marca'        => 'Nike',
                'categoria'    => 'Ropa',
                'disciplina'   => 'Entrenamiento funcional',
                'genero'       => 'Hombre',
                'precio'       => 2350.00,
                'precio_oferta'=> null,
                'destacado'    => true,
                'descripcion'  => 'Sudadera con capucha y cierre completo Nike Tech Fleece, ligera y térmica para entrenamiento diario.',
                'img_prefix'   => 'nike_tech_fleece_full_zip_hoodie',
                'glb'          => 'nike_tech_fleece_full_zip_hoodie.glb',
                'talla'        => $tallaM,
            ],
            [
                'nombre'       => 'Adidas Samba Classic Brown',
                'marca'        => 'Adidas',
                'categoria'    => 'Calzado',
                'disciplina'   => 'Fútbol',
                'genero'       => 'Unisex',
                'precio'       => 2290.00,
                'precio_oferta'=> 1990.00,
                'destacado'    => true,
                'descripcion'  => 'Zapatillas clásicas Adidas Samba en cuero marrón con las tres franjas blancas y suela de goma.',
                'img_prefix'   => 'old_adidas_samba_sneaker',
                'glb'          => 'old_adidas_samba_sneaker.glb',
                'talla'        => $talla42,
            ],
        ];

        foreach ($catalogo as $item) {
            $marca      = Marca::firstOrCreate(['nombre' => $item['marca']], ['activa' => true]);
            $categoria  = Categoria::firstOrCreate(['nombre' => $item['categoria']]);
            $disciplina = Disciplina::firstOrCreate(['nombre' => $item['disciplina']]);

            // Buscar la imagen por prefijo en public/img/productos/
            $archivos = glob(public_path('img/productos/' . $item['img_prefix'] . '*'));
            $rutaImg  = $archivos[0] ?? null;

            $blob = null;
            $mime = null;
            if ($rutaImg && file_exists($rutaImg)) {
                $blob = file_get_contents($rutaImg);
                $mime = mime_content_type($rutaImg) ?: 'image/jpeg';
            }

            // Buscar el .glb exacto o por coincidencia en public/modelos-3d/
            $rutaGlb = 'modelos-3d/' . $item['glb'];
            if (!file_exists(public_path($rutaGlb))) {
                $coincidenciasGlb = glob(public_path('modelos-3d/' . substr($item['img_prefix'], 0, 18) . '*.glb'));
                if (!empty($coincidenciasGlb)) {
                    $rutaGlb = 'modelos-3d/' . basename($coincidenciasGlb[0]);
                }
            }

            $producto = Producto::updateOrCreate(
                ['slug' => Str::slug($item['nombre'])],
                [
                    'tienda_id'     => $tienda->id,
                    'marca_id'      => $marca->id,
                    'categoria_id'  => $categoria->id,
                    'disciplina_id' => $disciplina->id,
                    'nombre'        => $item['nombre'],
                    'descripcion'   => $item['descripcion'],
                    'imagen_blob'   => $blob,
                    'imagen_mime'   => $mime,
                    'modelo_3d'     => file_exists(public_path($rutaGlb)) ? $rutaGlb : null,
                    'genero'        => $item['genero'],
                    'precio'        => $item['precio'],
                    'precio_oferta' => $item['precio_oferta'],
                    'destacado'     => $item['destacado'],
                    'activo'        => true,
                ]
            );

            // Crear variante con stock disponible para poder probar el carrito
            VarianteProducto::firstOrCreate(
                [
                    'producto_id' => $producto->id,
                    'talla_id'    => $item['talla']->id,
                    'color_id'    => $colorBase->id,
                ],
                [
                    'sku'    => 'SC-' . strtoupper(Str::random(6)),
                    'stock'  => 15,
                    'activo' => true,
                ]
            );

            $this->command->info("Cargado: {$producto->nombre} | Img: " . ($blob ? 'OK en BD' : 'Sin img') . " | 3D: " . ($producto->modelo_3d ?? 'Sin 3D'));
        }
    }
}