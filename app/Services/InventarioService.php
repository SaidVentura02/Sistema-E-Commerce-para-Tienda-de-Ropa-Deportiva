<?php

namespace App\Services;

use App\Models\Inventario;
use App\Models\VarianteProducto;
use App\Models\MovimientoInventario;
use App\Models\Tienda;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    //consultar existencias de una variante en una sucursal
    public function stockDisponible(int $variante_id, int $tienda_id, ?int $usuario_id = null): int
    {
        $inventario = Inventario::where('variante_id', $variante_id)->where('tienda_id', $tienda_id)
            ->selectRaw('GREATEST(stock - COALESCE((SELECT SUM(a.cantidad) FROM apartados a WHERE a.variante_id = inventarios.variante_id AND a.tienda_id = inventarios.tienda_id AND a.estado = ? AND a.fecha_expiracion > ? AND (? IS NULL OR a.user_id <> ?)), 0), 0) as disponible', ['ACTIVO', now(), $usuario_id, $usuario_id])->first();
        return (int) ($inventario?->disponible ?? 0);
    }

    //registrar venta
    public function descontarStock(int $variante_id, int $cantidad, int $user_id, ?int $tienda_id = null, ?string $referencia = null)
    {
        $this->validarCantidad($cantidad);

        return DB::transaction(function () use ($variante_id, $cantidad, $user_id, $tienda_id, $referencia) {
            $variante = $this->bloquearVariante($variante_id);
            $tienda_id = $tienda_id ?? $variante->producto->tienda_id;
            $this->validarTienda($tienda_id);

            if (!$variante->activo || !$variante->producto->activo) {
                throw ValidationException::withMessages(['producto' => 'El producto o la variante se encuentra inactivo.']);
            }

            app(ApartadoService::class)->consumirParaVenta($user_id, $variante_id, $tienda_id, $cantidad);
            $this->aplicarMovimiento($variante, $tienda_id, $user_id, 'VENTA', -$cantidad, 'Salida de inventario por venta', $referencia);

            return $variante->refresh();
        }, 3);
    }

    //registrar entrada de mercancia
    public function registrarEntrada(int $variante_id, int $tienda_id, int $cantidad, int $user_id, string $motivo, ?string $referencia = null, ?int $compra_detalle_id = null)
    {
        $this->validarCantidad($cantidad);

        return DB::transaction(function () use ($variante_id, $tienda_id, $cantidad, $user_id, $motivo, $referencia, $compra_detalle_id) {
            $variante = $this->bloquearVariante($variante_id);
            $this->validarTienda($tienda_id);

            return $this->aplicarMovimiento($variante, $tienda_id, $user_id, 'COMPRA', $cantidad, $motivo, $referencia, $compra_detalle_id);
        }, 3);
    }

     //registrar salida de mercancia
    public function registrarSalida(int $variante_id, int $tienda_id, int $cantidad, int $user_id, string $motivo, string $tipo = 'AJUSTE', ?string $referencia = null, array $datosSalida = [], ?int $stock_esperado = null): MovimientoInventario
    {
        $this->validarCantidad($cantidad);

        if (!in_array($tipo, ['AJUSTE', 'GARANTIA'], true)) {
            throw ValidationException::withMessages(['tipo' => 'El tipo de salida no es válido.']);
        }

        return DB::transaction(function () use ($variante_id, $tienda_id, $cantidad, $user_id, $motivo, $tipo, $referencia, $datosSalida, $stock_esperado) {
            $variante = $this->bloquearVariante($variante_id);
            $this->validarTienda($tienda_id);
            $this->verificarStockEsperado($variante_id, $tienda_id, $stock_esperado);

            $movimiento = $this->aplicarMovimiento($variante, $tienda_id, $user_id, $tipo, -$cantidad, $motivo, $referencia, null);

            $movimiento->update([
                'motivo_salida' => $datosSalida['motivo_salida'] ?? null,
                'destino' => $datosSalida['destino'] ?? null,
                'destinatario' => $datosSalida['destinatario'] ?? null,
            ]);

            return $movimiento;
        }, 3);
    }

    //ajustar existencias segun conteo fisico
    public function ajustarStock(int $variante_id, int $tienda_id, int $nuevo_stock, int $user_id, string $motivo, ?int $stock_esperado = null)
    {
        if ($nuevo_stock < 0) {
            throw ValidationException::withMessages(['stock' => 'Las existencias no pueden ser negativas.']);
        }

        return DB::transaction(function () use ($variante_id, $tienda_id, $nuevo_stock, $user_id, $motivo, $stock_esperado) {
            $variante = $this->bloquearVariante($variante_id);
            $this->validarTienda($tienda_id);

            $stock_actual = $this->verificarStockEsperado($variante_id, $tienda_id, $stock_esperado);
            $diferencia = $nuevo_stock - $stock_actual;

            if ($diferencia === 0) {
                throw ValidationException::withMessages(['stock' => 'Las existencias ingresadas coinciden con las actuales.']);
            }

            return $this->aplicarMovimiento($variante, $tienda_id, $user_id, 'AJUSTE', $diferencia, $motivo);
        }, 3);
    }

    //trasladar existencias entre sucursales
    public function trasladarStock(int $variante_id, int $tienda_origen_id, int $tienda_destino_id, int $cantidad, int $user_id, string $motivo, ?int $stock_origen_esperado = null, ?int $stock_destino_esperado = null)
    {
        $this->validarCantidad($cantidad);

        if ($tienda_origen_id === $tienda_destino_id) {
            throw ValidationException::withMessages(['tienda_destino_id' => 'La sucursal de destino debe ser diferente a la de origen.']);
        }

        return DB::transaction(function () use ($variante_id, $tienda_origen_id, $tienda_destino_id, $cantidad, $user_id, $motivo, $stock_origen_esperado, $stock_destino_esperado) {
            $variante = $this->bloquearVariante($variante_id);
            $origen = $this->validarTienda($tienda_origen_id);
            $destino = $this->validarTienda($tienda_destino_id);

            $this->verificarStockEsperado($variante_id, $origen->id, $stock_origen_esperado);
            $this->verificarStockEsperado($variante_id, $destino->id, $stock_destino_esperado);

            $inventarioOrigen = Inventario::where('variante_id', $variante_id)->where('tienda_id', $origen->id)->lockForUpdate()->first();
            $inventarioDestino = Inventario::where('variante_id', $variante_id)->where('tienda_id', $destino->id)->lockForUpdate()->first();

            $costoOrigen = $inventarioOrigen?->costo_promedio ?? '0.0000';
            $costoDestino = $inventarioDestino?->costo_promedio ?? '0.0000';
            $stockDestino = (int) ($inventarioDestino?->stock ?? 0);

            if ((float) $costoOrigen <= 0 || ($stockDestino > 0 && (float) $costoDestino <= 0)) {
                throw ValidationException::withMessages(['inventario' => 'La mercancía debe tener un costo asignado antes del traslado.']);
            }

            $valoracionDestino = DB::selectOne('SELECT ROUND((CAST(? AS DECIMAL(14,4)) * ? + CAST(? AS DECIMAL(14,4)) * ?) / ?, 4) AS costo', [$costoDestino, $stockDestino, $costoOrigen, $cantidad, $stockDestino + $cantidad]);

            $referencia = 'TR-' . Str::uuid();

            $salida = $this->aplicarMovimiento($variante, $origen->id, $user_id, 'AJUSTE', -$cantidad, Str::limit('Traslado hacia ' . $destino->nombre . ': ' . $motivo, 150, ''), $referencia);
            $entrada = $this->aplicarMovimiento($variante, $destino->id, $user_id, 'AJUSTE', $cantidad, Str::limit('Traslado desde ' . $origen->nombre . ': ' . $motivo, 150, ''), $referencia);
            Inventario::where('variante_id', $variante_id)->where('tienda_id', $destino->id)->update(['costo_promedio' => $valoracionDestino->costo]);

            return [
                'referencia' => $referencia,
                'salida' => $salida,
                'entrada' => $entrada,
                'stock_total' => (int) $variante->stock,
            ];
        }, 3);
    }

     //bloquear la variante durante una operacion
    private function bloquearVariante(int $variante_id): VarianteProducto
    {
        return VarianteProducto::whereKey($variante_id)->lockForUpdate()->firstOrFail();
    }

    //validar sucursal activa
    private function validarTienda(int $tienda_id): Tienda
    {
        $tienda = Tienda::whereKey($tienda_id)->where('activa', true)->first();

        if (!$tienda) {
            throw ValidationException::withMessages(['tienda_id' => 'La sucursal no existe o se encuentra inactiva.']);
        }

        return $tienda;
    }

    //validar cantidad
    private function validarCantidad(int $cantidad): void
    {
        if ($cantidad <= 0) {
            throw ValidationException::withMessages(['cantidad' => 'La cantidad debe ser mayor que cero.']);
        }
    }

    //obtener existencias actuales y comprobar la cantidad revisada
    private function verificarStockEsperado(int $variante_id, int $tienda_id, ?int $stock_esperado = null): int
    {
        $inventario = Inventario::where('variante_id', $variante_id)->where('tienda_id', $tienda_id)->lockForUpdate()->first();
        $stock_actual = (int) ($inventario?->stock ?? 0);

        if ($stock_esperado !== null && $stock_actual !== $stock_esperado) {
            throw ValidationException::withMessages(['stock' => 'Las existencias han cambiado desde que consultó el inventario. Revise las cantidades actualizadas antes de confirmar nuevamente.']);
        }

        return $stock_actual;
    }

    //actualizar inventario y registrar movimiento
    private function aplicarMovimiento(VarianteProducto $variante, int $tienda_id, int $user_id, string $tipo, int $cantidad, string $motivo, ?string $referencia = null, ?int $compra_detalle_id = null): MovimientoInventario
    {
        if (trim($motivo) === '' || mb_strlen($motivo) > 150) {
            throw ValidationException::withMessages(['motivo' => 'Ingrese un motivo válido de hasta 150 caracteres.']);
        }

        $inventario = Inventario::where('variante_id', $variante->id)->where('tienda_id', $tienda_id)->lockForUpdate()->first();

        $stock_anterior = (int) ($inventario?->stock ?? 0);
        $stock_posterior = $stock_anterior + $cantidad;
        // Bajo el mismo bloqueo de variante, no permitir que salidas o ajustes invadan reservas.
        if ($cantidad < 0 && $stock_posterior < app(ApartadoService::class)->reservadoBloqueado($variante->id, $tienda_id)) {
            throw ValidationException::withMessages(['stock' => 'Existen unidades reservadas. La salida excede el stock libre.']);
        }

        if ($stock_posterior < 0) {
            throw ValidationException::withMessages(['stock' => 'No existen suficientes unidades en esta sucursal.']);
        }

        if ($stock_posterior > 2147483647) {
            throw ValidationException::withMessages(['stock' => 'Se ha superado el límite de existencias permitido en esta sucursal.']);
        }

        if (!$inventario) {
            $inventario = new Inventario(['variante_id' => $variante->id, 'tienda_id' => $tienda_id]);
        }

        $inventario->stock = $stock_posterior;
        $inventario->save();

        //sincronizar stock general de la variante mediante lectura bloqueada
        $stock_total = Inventario::where('variante_id', $variante->id)->orderBy('tienda_id')->lockForUpdate()->get(['stock'])->sum('stock');

        if ($stock_total > 2147483647) {
            throw ValidationException::withMessages(['stock' => 'Se ha superado el límite de existencias permitido.']);
        }

        $variante->stock = (int) $stock_total;
        $variante->save();

        return MovimientoInventario::create([
            'variante_id' => $variante->id,
            'tienda_id' => $tienda_id,
            'user_id' => $user_id,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'motivo' => $motivo,
            'stock_anterior' => $stock_anterior,
            'stock_posterior' => $stock_posterior,
            'referencia' => $referencia,
            'compra_detalle_id' => $compra_detalle_id,
        ]);
    }
}
