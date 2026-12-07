<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VarianteProducto;
use App\Models\Apartado;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApartadoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rol = DB::table('roles')
            ->where('nombre', 'Cliente')
            ->first();

        if (!$rol) {
            $this->command->warn('No existe el rol Cliente.');
            return;
        }

        $clientes = User::where('role_id', $rol->id)->get();

        if ($clientes->isEmpty()) {
            $this->command->warn('No existen clientes registrados.');
            return;
        }

        $variantes = VarianteProducto::where('stock', '>=', 5)
            ->where('activo', true)
            ->orderBy('id')
            ->take(30)
            ->get();

        if ($variantes->count() < 30) {
            $this->command->warn('No existen suficientes variantes.');
            return;
        }

        foreach ($variantes as $i => $variante) {

            $cliente = $clientes[$i % $clientes->count()];

            if ($i < 18) {

                $estado = 'ACTIVO';
                $fecha_apartado = now()->subHours(2);
                $fecha_expiracion = now()->addDays(2);

            } elseif ($i < 25) {

                $estado = 'EXPIRADO';
                $fecha_apartado = now()->subDays(5);
                $fecha_expiracion = now()->subDays(2);

            } else {

                $estado = 'CANCELADO';
                $fecha_apartado = now()->subDays(1);
                $fecha_expiracion = now()->addDays(1);
            }

            Apartado::updateOrCreate(
                [
                    'user_id' => $cliente->id,
                    'variante_id' => $variante->id,
                ],
                [
                    'cantidad' => ($i % 3) + 1,
                    'fecha_apartado' => $fecha_apartado,
                    'fecha_expiracion' => $fecha_expiracion,
                    'estado' => $estado,
                ]
            );
        }
    }
}
