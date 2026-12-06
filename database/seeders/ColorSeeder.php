<?php

namespace Database\Seeders;

use App\Models\Color;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ColorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $colores = [
            'Negro' => '#000000',
            'Blanco' => '#FFFFFF',
            'Gris' => '#808080',
            'Gris claro' => '#D3D3D3',
            'Gris oscuro' => '#404040',
            'Rojo' => '#FF0000',
            'Rojo vino' => '#800020',
            'Azul' => '#0000FF',
            'Azul marino' => '#000080',
            'Azul cielo' => '#87CEEB',
            'Azul rey' => '#4169E1',
            'Verde' => '#008000',
            'Verde lima' => '#32CD32',
            'Verde oliva' => '#808000',
            'Verde militar' => '#4B5320',
            'Amarillo' => '#FFFF00',
            'Amarillo neon' => '#CCFF00',
            'Naranja' => '#FFA500',
            'Naranja neon' => '#FF5F1F',
            'Rosado' => '#FFC0CB',
            'Fucsia' => '#FF00FF',
            'Morado' => '#800080',
            'Lila' => '#C8A2C8',
            'Turquesa' => '#40E0D0',
            'Celeste' => '#ADD8E6',
            'Beige' => '#F5F5DC',
            'Cafe' => '#964B00',
            'Crema' => '#FFFDD0',
            'Dorado' => '#FFD700',
            'Plateado' => '#C0C0C0',
        ];

        foreach ($colores as $nombre => $codigo_hex) {
            Color::updateOrCreate(
                ['nombre' => $nombre],
                ['codigo_hex' => $codigo_hex]
            );
        }
    }
}
