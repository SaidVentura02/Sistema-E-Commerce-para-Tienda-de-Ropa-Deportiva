<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        #creacion de roles desde seeder
        $roles = [
            ['Administrador', 'Administrador, posee todos los privilegios'],
            ['Operador', 'Empleado, posee acceso a funciones limitadas'],
            ['Cliente', 'Cliente, usuario que realiza compras en la tienda']
        ];

        foreach($roles as [$nombre, $descripcion]){
            Role::updateOrCreate([
                'nombre' => $nombre,
                'descripcion' => $descripcion
           ]);
        }

        /* #esto para cuando debamos modificar datos de lo ya creado en tidb no descomentar si no se usa
        Role::upsert([
            [
                'nombre' => 'Administrador',
                'descripcion' => 'Administrador, posee todos los privilegios'
            ],
            [
                'nombre' => 'Operador',
                'descripcion' => 'Empleado, posee acceso a funciones limitadas'
            ],
            [
                'nombre' => 'Cliente',
                'descripcion' => 'Cliente, usuario que realiza compras en la tienda'
            ]
        ], ['nombre'], ['descripcion']);*/
    }
}
