<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::pluck('id', 'nombre');

        $users = [
            ['Admin', 'Administrador', '9888-1234', '08011980122341', 'admin@sportcenter.com', 'admin123'],
            ['Cliente', 'Cliente', '9764-2452', '08011993445329', 'cliente@sportcenter.com', 'cliente123'],
            ['Empleado', 'Operador', '8810-3451', '01022000133245', 'operador@sportcenter.com', 'operador123']
        ];

        foreach($users as [$name, $role, $telefono, $rtn, $email, $password]){
            User::updateOrCreate([
                'name' => $name,
                'role_id' => $roles[$role],
                'telefono' => $telefono,
                'rtn' => $rtn,
                'email' => $email,
                'password' => Hash::make($password),
                'activo' => true
            ]);
        }
    }
}
