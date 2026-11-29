<?php

namespace App\Services;

use App\Models\VarianteProducto;
use App\Models\MovimientoInventario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


//para quien le toque el carrito, esta funcion es para descontar del stock cuando se haga una transaccion
//no debe ser usada mas qeu cuando se venda o haya un cambio en el stock de algun producto osea en el checkout
class InventarioService
{
    public function descontarStock(
        int $variante_id,
        int $cantidad,
        int $user_id
    ) {
        return DB::transaction(function () use (
            $variante_id,
            $cantidad,
            $user_id
        ) {
            if ($cantidad <= 0) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La cantidad debe ser mayor que cero.',
                ]);
            }
            $variante = VarianteProducto::where('id', $variante_id)
                ->where('activo', true)
                ->lockForUpdate()
                ->firstOrFail();
            if ($variante->stock < $cantidad) {
                throw ValidationException::withMessages([
                    'stock' => 'No existe suficiente stock disponible.',
                ]);
            }
            $variante->stock = $variante->stock - $cantidad;
            $variante->save();

            MovimientoInventario::create([
                'variante_id' => $variante->id,
                'user_id' => $user_id,
                'tipo' => 'VENTA',
                'cantidad' => -$cantidad,
                'motivo' => 'Salida de inventario por venta',
            ]);
            return $variante;
        });
    }
}