<?php

namespace App\Services;

use App\Models\Apartado;
use App\Models\Carrito;
use App\Models\Inventario;
use App\Models\Tienda;
use App\Models\VarianteProducto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApartadoService
{
    public static function vigentes(): Builder
    {
        return Apartado::query()->whereNotNull('tienda_id')
            ->where('estado', 'ACTIVO')->where('fecha_expiracion', '>', now());
    }

    // Las reservas no cambian el stock físico ni la contabilidad.
    public function reservar(int $usuario, int $tienda, int $variante, int $cantidad, bool $desdeCarrito = false): Apartado
    {
        return DB::transaction(function () use ($usuario, $tienda, $variante, $cantidad, $desdeCarrito) {
            app(CarritoService::class)->bloquearUsuario($usuario);
            $v = VarianteProducto::whereKey($variante)->lockForUpdate()->firstOrFail();
            $this->validarVariante($v, $tienda);
            $stock = (int) Inventario::where('variante_id', $variante)->where('tienda_id', $tienda)->lockForUpdate()->first()?->stock;
            $reservado = $this->reservadoBloqueado($variante, $tienda);
            $item = null;
            if ($desdeCarrito) {
                $carrito = Carrito::where('user_id', $usuario)->where('tienda_id', $tienda)->first();
                $item = $carrito?->items()->where('variante_id', $variante)->first();
                if (!$item) $this->error('El articulo no se encuentra en tu carrito.');
                if (self::vigentes()->where('user_id', $usuario)->where('variante_id', $variante)->where('tienda_id', $tienda)->exists()) {
                    $this->error('Ya tienes reservas de esta variante. Gestiona primero tus apartados.');
                }
                $cantidad = (int) $item->cantidad;
            }
            if ($cantidad < 1 || $cantidad > 9999 || $cantidad > $stock - $reservado) {
                $this->error('No existen suficientes unidades libres para apartar.');
            }
            $ahora = now();
            $apartado = new Apartado;
            $apartado->forceFill([
                'user_id' => $usuario, 'tienda_id' => $tienda, 'variante_id' => $variante,
                'cantidad' => $cantidad, 'fecha_apartado' => $ahora,
                'fecha_expiracion' => $ahora->copy()->addHours(48), 'estado' => 'ACTIVO',
            ])->save();
            if ($item) $item->delete();
            return $apartado;
        }, 3);
    }

    // Debe invocarse mientras la variante está bloqueada dentro de una transacción.
    public function reservadoBloqueado(int $variante, int $tienda): int
    {
        return (int) self::vigentes()->where('variante_id', $variante)->where('tienda_id', $tienda)
            ->orderBy('id')->lockForUpdate()->get(['id', 'cantidad'])->sum('cantidad');
    }

    // Compra propia: consume primero las reservas vigentes, sin duplicar movimientos.
    public function consumirParaVenta(int $usuario, int $variante, int $tienda, int $cantidad): void
    {
        $restante = $cantidad;
        $reservas = self::vigentes()->where('user_id', $usuario)->where('variante_id', $variante)
            ->where('tienda_id', $tienda)->orderBy('id')->lockForUpdate()->get();
        foreach ($reservas as $reserva) {
            if ($restante === 0) break;
            $consumidas = min($restante, (int) $reserva->cantidad);
            if ($consumidas === (int) $reserva->cantidad) {
                $reserva->estado = 'COMPRADO';
            } else {
                $reserva->cantidad -= $consumidas;
            }
            $reserva->save();
            $restante -= $consumidas;
        }
    }

    public function cancelar(int $usuario, int $id): void
    {
        DB::transaction(function () use ($usuario, $id) {
            app(CarritoService::class)->bloquearUsuario($usuario);
            $base = Apartado::where('user_id', $usuario)->whereNotNull('tienda_id')->findOrFail($id);
            VarianteProducto::whereKey($base->variante_id)->lockForUpdate()->firstOrFail();
            $reserva = Apartado::where('user_id', $usuario)->lockForUpdate()->findOrFail($id);
            if ($reserva->estado !== 'ACTIVO') return;
            $reserva->estado = \Illuminate\Support\Carbon::parse($reserva->fecha_expiracion)->isFuture() ? 'CANCELADO' : 'EXPIRADO';
            $reserva->save();
        }, 3);
    }

    public function pasarAlCarrito(int $usuario, int $id, int $tienda): void
    {
        DB::transaction(function () use ($usuario, $id, $tienda) {
            $carritos = app(CarritoService::class);
            $carritos->bloquearUsuario($usuario);
            $base = self::vigentes()->where('user_id', $usuario)->where('tienda_id', $tienda)->findOrFail($id);
            $v = VarianteProducto::whereKey($base->variante_id)->lockForUpdate()->firstOrFail();
            $reserva = self::vigentes()->where('user_id', $usuario)->where('tienda_id', $tienda)->lockForUpdate()->findOrFail($id);
            $this->validarVariante($v, $tienda);
            $carrito = Carrito::firstOrCreate(['user_id' => $usuario, 'tienda_id' => $tienda], ['estado' => 'activo']);
            $actual = (int) $carrito->items()->where('variante_id', $v->id)->value('cantidad');
            // Idempotente: no suma la misma reserva cada vez que se pulsa comprar.
            $totalPropio = (int) self::vigentes()->where('user_id', $usuario)->where('variante_id', $v->id)
                ->where('tienda_id', $tienda)->orderBy('id')->lockForUpdate()->get(['id', 'cantidad'])->sum('cantidad');
            $cantidad = max($actual, $totalPropio);
            $carritos->validarExistencias($tienda, $v->id, $cantidad, $usuario);
            $carrito->items()->updateOrCreate(['variante_id' => $v->id], ['cantidad' => $cantidad]);
        }, 3);
    }

    public function expirar(): int
    {
        // El cálculo de disponibilidad ignora vencidos incluso sin scheduler.
        return Apartado::whereNotNull('tienda_id')->where('estado', 'ACTIVO')
            ->where('fecha_expiracion', '<=', now())->update(['estado' => 'EXPIRADO']);
    }

    private function validarVariante(VarianteProducto $v, int $tienda): void
    {
        if (!$v->activo || !$v->producto?->activo || !Tienda::whereKey($tienda)->where('activa', true)->exists()) {
            $this->error('El producto, la variante o la sucursal no esta disponible.');
        }
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['apartado' => $mensaje]);
    }
}
