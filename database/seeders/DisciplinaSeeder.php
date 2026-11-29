<?php

namespace Database\Seeders;

use App\Models\Disciplina;
use Illuminate\Database\Seeder;

class DisciplinaSeeder extends Seeder
{
    public function run(): void
    {
        $disciplinas = [
            'Fútbol' => 'Equipamiento para cancha y entrenamiento',
            'Running' => 'Ropa y calzado para correr',
            'Basketball' => 'Equipamiento para cancha de baloncesto',
            'Gimnasio' => 'Ropa para pesas y entrenamiento de fuerza',
            'Yoga' => 'Prendas cómodas para yoga y pilates',
            'Natación' => 'Trajes de baño y accesorios',
            'Ciclismo' => 'Ropa técnica para ciclismo',
            'Tenis' => 'Ropa y calzado para canchas de tenis',
            'Voleibol' => 'Equipamiento para voleibol',
            'Béisbol' => 'Equipamiento para béisbol',
            'Atletismo' => 'Ropa y calzado para pista y campo',
            'Entrenamiento funcional' => 'Ropa versátil para circuitos y crossfit',
            'Boxeo' => 'Guantes, protecciones y ropa para boxeo',
            'Artes marciales' => 'Uniformes y protecciones para combate',
            'Senderismo' => 'Ropa y calzado para caminatas en montaña',
            'Golf' => 'Ropa y accesorios para golf',
            'Pádel' => 'Equipamiento para canchas de pádel',
            'Rugby' => 'Ropa resistente y protecciones para rugby',
            'Balonmano' => 'Equipamiento para balonmano',
            'Skateboarding' => 'Ropa y calzado para skate',
        ];

        foreach ($disciplinas as $nombre => $descripcion) {
            Disciplina::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }
    }
}