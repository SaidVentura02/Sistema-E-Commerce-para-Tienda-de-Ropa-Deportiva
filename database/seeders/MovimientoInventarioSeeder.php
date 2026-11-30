<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VarianteProducto;
use App\Models\MovimientoInventario;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MovimientoInventarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
     public function run(): void
    {
        $usuario = User::whereIn(
            'role_id',
            DB::table('roles')
                ->whereIn('nombre', ['Admin', 'Operador'])
                ->pluck('id')
        )->first();

        if (!$usuario) {
            $usuario = User::first();
        }

        if (!$usuario) {
            $this->command->warn('No existen usuarios registrados.');
            return;
        }

        $variantes = VarianteProducto::all();

        foreach ($variantes as $variante) {

            $venta = 5;
            $garantia = 1;
            $ajuste = 2;

            $compra = $variante->stock
                + $venta
                + $garantia
                - $ajuste;

            $movimientos = [
                [
                    'tipo' => 'COMPRA',
                    'cantidad' => $compra,
                    'motivo' => 'Compra inicial de inventario',
                ],
                [
                    'tipo' => 'AJUSTE',
                    'cantidad' => $ajuste,
                    'motivo' => 'Ajuste positivo de inventario',
                ],
                [
                    'tipo' => 'VENTA',
                    'cantidad' => -$venta,
                    'motivo' => 'Venta de producto',
                ],
                [
                    'tipo' => 'GARANTIA',
                    'cantidad' => -$garantia,
                    'motivo' => 'Salida de producto por garantia',
                ],
            ];

            foreach ($movimientos as $movimiento) {

                MovimientoInventario::updateOrCreate(
                    [
                        'variante_id' => $variante->id,
                        'tipo' => $movimiento['tipo'],
                        'motivo' => $movimiento['motivo'],
                    ],
                    [
                        'user_id' => $usuario->id,
                        'cantidad' => $movimiento['cantidad'],
                    ]
                );
            }
        }
    }
}
