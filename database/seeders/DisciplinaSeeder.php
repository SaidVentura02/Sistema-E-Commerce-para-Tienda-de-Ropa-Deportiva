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
            'Lifestyle' => 'Calzado y ropa para uso diario',
            'Voleibol' => 'Equipamiento para voleibol',
            'Béisbol' => 'Equipamiento para béisbol',
            'Entrenamiento funcional' => 'Ropa versátil para circuitos y crossfit',
            'Boxeo' => 'Guantes, protecciones y ropa para boxeo',
            'Pádel' => 'Equipamiento para canchas de pádel',
        ];

        foreach ($disciplinas as $nombre => $descripcion) {
            Disciplina::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }
    }
}