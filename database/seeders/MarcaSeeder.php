<?php

namespace Database\Seeders;

use App\Models\Marca;
use Illuminate\Database\Seeder;

class MarcaSeeder extends Seeder
{
    public function run(): void
    {
        $marcas = [
            'Nike', 'Adidas', 'Puma', 'Under Armour', 'Reebok',
            'New Balance', 'Asics', 'Umbro', 'Fila', 'Columbia',
            'Mizuno', 'Hoka', 'Brooks', 'Skechers', 'Champion',
            'Converse', 'Jordan', 'Lotto', 'Kappa', 'Speedo',
        ];

        foreach ($marcas as $nombre) {
            Marca::updateOrCreate(['nombre' => $nombre], ['activa' => true]);
        }
    }
}