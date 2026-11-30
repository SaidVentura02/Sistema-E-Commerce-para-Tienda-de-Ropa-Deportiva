<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['Administrador', 'Administrador, posee todos los privilegios'],
            ['Operador', 'Empleado, posee acceso a funciones limitades']
        ];

        foreach($roles as [$nombre, $descripcion]){
            Role::updateOrCreate([
                'nombre' => $nombre,
                'descripcion' => $descripcion
            ]);
        }
    }
}
