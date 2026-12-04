<?php

namespace App\Http\Controllers;

use App\Models\VarianteProducto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CarritoController extends Controller
{
    public function index()
    {
        $carrito = session('carrito', []);
        $resumen = $this->calcularResumen($carrito);

        return view('tienda.carrito', compact('carrito', 'resumen'));
    }

    public function agregar(Request $request)
    {
        $request->validate([
            'variante_id' => 'required|integer|exists:variantes_productos,id',
            'cantidad'    => 'required|integer|min:1',
        ]);

        if (!Auth::check()) {
            session([
                'carrito_pendiente' => [
                    'variante_id' => (int) $request->variante_id,
                    'cantidad'    => (int) $request->cantidad,
                ],
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok'            => false,
                    'requires_auth' => true,
                    'redirect'      => route('login'),
                    'mensaje'       => 'Inicia sesión para agregar el producto a tu carrito.',
                ], 401);
            }

            return redirect()->route('login')
                ->with('info', 'Inicia sesión para agregar el producto a tu carrito.');
        }

        $resultado = $this->insertarVarianteEnCarrito((int) $request->variante_id, (int) $request->cantidad);

        if (!$resultado['ok']) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json($resultado, 422);
            }

            return back()->withErrors(['stock' => $resultado['mensaje']]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($resultado);
        }

        return redirect()->route('carrito.index')
            ->with('success', $resultado['mensaje']);
    }

    public function procesarPendiente(): bool
    {
        $pendiente = session()->pull('carrito_pendiente');

        if (!$pendiente || empty($pendiente['variante_id'])) {
            return false;
        }

        $resultado = $this->insertarVarianteEnCarrito(
            (int) $pendiente['variante_id'],
            max(1, (int) ($pendiente['cantidad'] ?? 1))
        );

        return (bool) ($resultado['ok'] ?? false);
    }

    private function insertarVarianteEnCarrito(int $varianteId, int $cantidad): array
    {
        $variante = VarianteProducto::with([
                'producto.categoria',
                'producto.disciplina',
                'producto.imagenPrincipal',
                'talla',
                'color',
            ])
            ->where('id', $varianteId)
            ->where('activo', true)
            ->first();

        if (!$variante) {
            return [
                'ok'      => false,
                'mensaje' => 'La variante seleccionada no está disponible.',
            ];
        }

        $carrito = session('carrito', []);
        $cantidadActual = $carrito[$variante->id]['cantidad'] ?? 0;
        $nuevaCantidad = $cantidadActual + $cantidad;

        if ($nuevaCantidad > $variante->stock) {
            return [
                'ok'      => false,
                'mensaje' => "Stock insuficiente. Solo hay {$variante->stock} unidades disponibles.",
            ];
        }

        $producto = $variante->producto;
        $precioUnitario = $producto->precio_oferta ?? $producto->precio;
        $tiendaId = $producto->tienda_id ?? 1;
        $tiendaNombre = DB::table('tiendas')->where('id', $tiendaId)->value('nombre') ?? 'Sucursal Principal';

        $carrito[$variante->id] = [
            'variante_id'     => $variante->id,
            'producto_id'     => $producto->id,
            'tienda_id'       => $tiendaId,
            'tienda_nombre'   => $tiendaNombre,
            'nombre'          => $producto->nombre,
            'categoria'       => ($producto->categoria->nombre ?? 'Deportes') . ' · ' . ($producto->disciplina->nombre ?? ''),
            'talla'           => $variante->talla->nombre ?? 'Única',
            'color'           => $variante->color->nombre ?? 'Estándar',
            'precio'          => (float) $precioUnitario,
            'precio_original' => $producto->precio_oferta ? (float) $producto->precio : null,
            'cantidad'        => $nuevaCantidad,
            'stock_max'       => $variante->stock,
            'imagen'          => $producto->url_imagen ?? asset('img/productos/no-disponible.jpg'),
        ];

        session(['carrito' => $carrito]);

        return [
            'ok'      => true,
            'mensaje' => 'Producto agregado al carrito.',
            'carrito' => array_values($carrito),
            'resumen' => $this->calcularResumen($carrito),
        ];
    }

    public function actualizar(Request $request)
    {
        $request->validate([
            'variante_id' => 'required|integer',
            'cantidad'    => 'required|integer|min:1',
        ]);

        $carrito = session('carrito', []);
        $id = $request->variante_id;

        if (!isset($carrito[$id])) {
            return response()->json([
                'ok'      => false,
                'mensaje' => 'El artículo no está en el carrito.',
            ], 404);
        }

        $variante = VarianteProducto::where('id', $id)
            ->where('activo', true)
            ->first();

        if (!$variante || $request->cantidad > $variante->stock) {
            $max = $variante ? $variante->stock : 0;

            return response()->json([
                'ok'      => false,
                'mensaje' => "Solo hay {$max} unidades disponibles en inventario.",
            ], 422);
        }

        $carrito[$id]['cantidad'] = (int) $request->cantidad;
        $carrito[$id]['stock_max'] = $variante->stock;
        session(['carrito' => $carrito]);

        return response()->json([
            'ok'      => true,
            'carrito' => array_values($carrito),
            'resumen' => $this->calcularResumen($carrito),
        ]);
    }

    public function eliminar(int $varianteId)
    {
        $carrito = session('carrito', []);
        unset($carrito[$varianteId]);
        session(['carrito' => $carrito]);

        return response()->json([
            'ok'      => true,
            'carrito' => array_values($carrito),
            'resumen' => $this->calcularResumen($carrito),
        ]);
    }

    public function vaciar()
    {
        session()->forget('carrito');

        return response()->json([
            'ok'      => true,
            'carrito' => [],
            'resumen' => $this->calcularResumen([]),
        ]);
    }

    private function calcularResumen(array $carrito): array
    {
        $unidades = 0;
        $subtotal = 0.0;

        foreach ($carrito as $item) {
            $unidades += $item['cantidad'];
            $subtotal += $item['precio'] * $item['cantidad'];
        }

        $isv = round($subtotal * 0.15, 2);
        $total = round($subtotal + $isv, 2);

        return [
            'unidades' => $unidades,
            'subtotal' => $subtotal,
            'isv'      => $isv,
            'total'    => $total,
        ];
    }
}