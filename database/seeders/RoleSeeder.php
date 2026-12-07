<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Administrador' => 'Administrador, posee todos los privilegios',
            'Operador' => 'Empleado, posee acceso a funciones limitadas',
            'Cliente' => 'Cliente, usuario que realiza compras en la tienda',
            'Vendedor' => 'Consulta de pedidos y facturas',
            'Bodeguero' => 'Inventario, recepcion y despacho',
        ];
        foreach ($roles as $nombre => $descripcion) {
            Role::firstOrCreate(['nombre'=>$nombre],['descripcion'=>$descripcion]);
        }
    }
}
