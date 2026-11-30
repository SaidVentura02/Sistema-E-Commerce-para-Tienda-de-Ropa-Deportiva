<?php

namespace Database\Seeders;

use App\Models\Talla;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TallaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tallas = [
            'Ropa' => [
                'XXS', 'XS', 'S', 'M', 'L',
                'XL', 'XXL', '3XL', '4XL', '5XL'
            ],

            'Calzado' => [
                '32', '33', '34', '35', '36',
                '37', '38', '39', '40', '41',
                '42', '43', '44', '45', '46'
            ],

            'Accesorios' => [
                'Unica', 'S', 'M', 'L', 'XL'
            ],
        ];

        foreach ($tallas as $tipo => $nombres) {
            foreach ($nombres as $orden => $nombre) {
                Talla::updateOrCreate(
                    [
                        'nombre' => $nombre,
                        'tipo' => $tipo,
                    ],
                    [
                        'orden' => $orden + 1,
                        'stock_minimo' => 3,
                    ]
                );
            }
        }
    }
}
