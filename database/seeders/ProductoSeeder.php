<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Disciplina;
use App\Models\Marca;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $tiendaId = DB::table('tiendas')->where('codigo_establecimiento', '001')->value('id')
            ?? DB::table('tiendas')->value('id');
        $marcas = Marca::pluck('id', 'nombre');
        $categorias = Categoria::pluck('id', 'nombre');
        $disciplinas = Disciplina::pluck('id', 'nombre');

        // nombre, marca, categoría, disciplina, género, precio, precio de oferta, destacado
        $productos = [
            ['Camiseta Dri-FIT Running', 'Nike', 'Camisetas', 'Running', 'Hombre', 850, null, true],
            ['Camiseta Entrenamiento Tiro', 'Adidas', 'Camisetas', 'Fútbol', 'Hombre', 790, 650, false],
            ['Camiseta Compresión HeatGear', 'Under Armour', 'Ropa de compresión', 'Gimnasio', 'Hombre', 920, null, false],
            ['Short Running Ligero', 'Nike', 'Shorts', 'Running', 'Hombre', 680, null, true],
            ['Short Entrenamiento Tiro', 'Adidas', 'Shorts', 'Fútbol', 'Hombre', 620, 520, false],
            ['Short Basketball Dri-FIT', 'Jordan', 'Shorts', 'Basketball', 'Hombre', 890, null, false],
            ['Legging Alto Rendimiento', 'Nike', 'Leggings', 'Gimnasio', 'Mujer', 1050, null, true],
            ['Legging Yoga Seamless', 'Puma', 'Leggings', 'Yoga', 'Mujer', 960, 780, false],
            ['Top Deportivo Soporte Medio', 'Under Armour', 'Ropa de compresión', 'Gimnasio', 'Mujer', 740, null, false],
            ['Camiseta Running Light', 'Asics', 'Camisetas', 'Running', 'Mujer', 780, null, false],
            ['Sudadera con Capucha Club', 'Puma', 'Sudaderas', 'Entrenamiento funcional', 'Unisex', 1350, 1090, false],
            ['Chaqueta Cortaviento', 'Columbia', 'Chaquetas', 'Running', 'Unisex', 1980, null, true],
            ['Chaqueta Térmica Training', 'Adidas', 'Chaquetas', 'Gimnasio', 'Hombre', 1750, null, false],
            ['Pantalón Jogger Tech', 'Nike', 'Pantalones', 'Entrenamiento funcional', 'Hombre', 1290, null, false],
            ['Pantalón Entrenamiento Tapered', 'Adidas', 'Pantalones', 'Fútbol', 'Hombre', 1150, 920, false],
            ['Zapatillas Running Pegasus', 'Nike', 'Calzado', 'Running', 'Hombre', 3850, null, true],
            ['Zapatillas Running Boost Light', 'Adidas', 'Calzado', 'Running', 'Mujer', 4200, 3590, true],
            ['Zapatillas Gel Nimbus', 'Asics', 'Calzado', 'Running', 'Unisex', 4400, null, false],
            ['Zapatillas Fresh Foam', 'New Balance', 'Calzado', 'Running', 'Mujer', 3200, null, false],
            ['Tenis Basketball Court', 'Jordan', 'Calzado', 'Basketball', 'Hombre', 3950, null, true],
            ['Tacos Fútbol Predator', 'Adidas', 'Calzado', 'Fútbol', 'Hombre', 3100, 2650, false],
            ['Tacos Fútbol Phantom', 'Nike', 'Calzado', 'Fútbol', 'Hombre', 3400, null, false],
            ['Tenis Training Metcon', 'Nike', 'Calzado', 'Gimnasio', 'Mujer', 2950, null, false],
            ['Medias Deportivas Pack x3', 'Puma', 'Medias', 'Running', 'Unisex', 360, null, false],
            ['Medias Basketball Elite', 'Nike', 'Medias', 'Basketball', 'Unisex', 290, 240, false],
            ['Gorra Running Aerobill', 'Nike', 'Gorras', 'Running', 'Unisex', 480, null, false],
            ['Mochila Deportiva 30L', 'Under Armour', 'Mochilas', 'Gimnasio', 'Unisex', 1250, null, false],
            ['Bolso Gimnasio Duffel', 'Adidas', 'Mochilas', 'Gimnasio', 'Unisex', 1450, 1190, false],
            ['Banda Elástica Resistencia', 'Reebok', 'Accesorios', 'Entrenamiento funcional', 'Unisex', 390, null, false],
            ['Balón Fútbol Club', 'Umbro', 'Accesorios', 'Fútbol', 'Unisex', 690, 590, true],
            ['Top Deportivo Yoga Flow', 'Puma', 'Tops deportivos', 'Yoga', 'Mujer', 680, null, false],
            ['Pantalón Yoga Relax', 'Nike', 'Pantalones', 'Yoga', 'Mujer', 1100, 890, false],
            ['Zapatillas Classic Leather', 'Reebok', 'Calzado', 'Lifestyle', 'Unisex', 2650, null, false],
            ['Balón Voleibol Club', 'Mizuno', 'Accesorios', 'Voleibol', 'Unisex', 590, null, false],
            ['Zapatillas Voleibol Wave Lightning', 'Mizuno', 'Calzado', 'Voleibol', 'Mujer', 3350, 2890, false],
            ['Rodilleras Voleibol Protección', 'Mizuno', 'Protecciones', 'Voleibol', 'Unisex', 420, null, false],
            ['Camiseta Béisbol Jersey', 'Nike', 'Camisetas', 'Béisbol', 'Hombre', 950, null, false],
            ['Gorra Béisbol Ajustable', 'Nike', 'Gorras', 'Béisbol', 'Unisex', 520, 420, false],
            ['Guante Béisbol Cuero', 'Mizuno', 'Guantes', 'Béisbol', 'Unisex', 2400, null, false],
            ['Guantes Boxeo Entrenamiento', 'Adidas', 'Guantes', 'Boxeo', 'Unisex', 1450, null, false],
            ['Short Boxeo Satín', 'Fila', 'Shorts', 'Boxeo', 'Hombre', 780, 650, false],
            ['Botas Boxeo Caña Alta', 'Adidas', 'Calzado', 'Boxeo', 'Hombre', 2850, null, false],
            ['Raqueta Pádel Control', 'Adidas', 'Accesorios', 'Pádel', 'Unisex', 3900, 3400, false],
            ['Zapatillas Pádel Court', 'Asics', 'Calzado', 'Pádel', 'Hombre', 2950, null, false],
            ['Polo Pádel Club', 'Lotto', 'Polos', 'Pádel', 'Hombre', 690, null, false],
        ];

        foreach ($productos as [$nombre, $marca, $categoria, $disciplina, $genero, $precio, $oferta, $destacado]) {
            Producto::updateOrCreate(
                ['slug' => Str::slug($nombre)],
                [
                    'tienda_id' => $tiendaId,
                    'marca_id' => $marcas[$marca],
                    'categoria_id' => $categorias[$categoria],
                    'disciplina_id' => $disciplinas[$disciplina],
                    'nombre' => $nombre,
                    'descripcion' => "{$nombre} de {$marca}, pensado para {$disciplina}.",
                    'genero' => $genero,
                    'precio' => $precio,
                    'precio_oferta' => $oferta,
                    'destacado' => $destacado,
                    'activo' => true,
                ]
            );
        }
    }
}