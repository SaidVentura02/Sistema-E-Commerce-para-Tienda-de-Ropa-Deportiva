<?php

namespace App\Http\Controllers;

use App\Services\CarritoService;
use App\Services\SucursalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CarritoController extends Controller
{
    public function __construct(private CarritoService $servicio)
    {
    }

    public function index()
    {
        $carrito = $this->servicio->actual();
        $resumen = $this->servicio->resumen($carrito);

        return view('tienda.carrito', compact('carrito', 'resumen'));
    }

    public function agregar(Request $request)
    {
        $request->validate([
            'variante_id' => 'required|integer|exists:variantes_productos,id',
            'cantidad' => 'required|integer|min:1|max:2147483647'
        ]);

        $tienda_id = app(SucursalService::class)->id();

        if (!Auth::check()) {
            session(['carrito_pendiente' => [
                'variante_id' => (int) $request->variante_id,
                'cantidad' => (int) $request->cantidad,
                'tienda_id' => $tienda_id
            ]]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'requires_auth' => true,
                    'redirect' => route('login'),
                    'mensaje' => 'Inicia sesión para agregar el producto a tu carrito.'
                ], 401);
            }

            return redirect()->route('login')->with('info', 'Inicia sesión para agregar el producto a tu carrito.');
        }

        abort_unless(Auth::user()->activo && Auth::user()->role?->nombre === 'Cliente', 403, 'Esta cuenta no puede realizar compras.');

        try {
            $carrito = $this->servicio->agregar(Auth::id(), $tienda_id, (int) $request->variante_id, (int) $request->cantidad);

            if ($request->expectsJson() || $request->ajax()) {
                return $this->respuesta($carrito, 'Producto agregado al carrito.');
            }

            return redirect()->route('carrito.index')->with('success', 'Producto agregado al carrito.');
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) return $this->respuestaError($e);

            return back()->withErrors($e->errors());
        }
    }

    public function procesarPendiente(): bool
    {
        $pendiente = session()->pull('carrito_pendiente');

        if (!$pendiente || !Auth::check() || empty($pendiente['variante_id'])) return false;
        if (!Auth::user()->activo || Auth::user()->role?->nombre !== 'Cliente') return false;

        $tienda_id = (int) ($pendiente['tienda_id'] ?? app(SucursalService::class)->id());

        try {
            $this->servicio->agregar(Auth::id(), $tienda_id, (int) $pendiente['variante_id'], max(1, (int) ($pendiente['cantidad'] ?? 1)));
            session(['tienda_id' => $tienda_id]);

            return true;
        } catch (ValidationException $e) {
            return false;
        }
    }

    public function actualizar(Request $request)
    {
        $request->validate([
            'variante_id' => 'required|integer',
            'cantidad' => 'required|integer|min:1|max:2147483647'
        ]);

        try {
            $carrito = $this->servicio->actualizar(Auth::id(), app(SucursalService::class)->id(), (int) $request->variante_id, (int) $request->cantidad);

            return $this->respuesta($carrito, 'Carrito actualizado correctamente.');
        } catch (ValidationException $e) {
            return $this->respuestaError($e);
        }
    }

    public function eliminar(int $varianteId)
    {
        $carrito = $this->servicio->eliminar(Auth::id(), app(SucursalService::class)->id(), $varianteId);

        return $this->respuesta($carrito, 'Producto eliminado del carrito.');
    }

    public function vaciar()
    {
        $this->servicio->vaciar(Auth::id(), app(SucursalService::class)->id());

        return $this->respuesta([], 'Carrito vaciado correctamente.');
    }

    private function respuesta(array $carrito, string $mensaje)
    {
        return response()->json([
            'ok' => true,
            'mensaje' => $mensaje,
            'carrito' => array_values($carrito),
            'resumen' => $this->servicio->resumen($carrito)
        ]);
    }

    private function respuestaError(ValidationException $e)
    {
        return response()->json([
            'ok' => false,
            'mensaje' => collect($e->errors())->flatten()->first(),
            'errors' => $e->errors()
        ], 422);
    }
}