<?php

namespace App\Services;

use App\Models\Carrito;
use App\Models\User;
use App\Models\Tienda;
use App\Models\VarianteProducto;
use App\Models\Inventario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarritoService
{
    //carrito del usuario y sucursal seleccionada
    public function actual(): array
    {
        $usuario = Auth::user();

        if (!$usuario || !$usuario->activo || $usuario->role?->nombre !== 'Cliente') return [];

        $tienda_id = app(SucursalService::class)->id();
        $clave = 'carrito.actual.' . $usuario->id . '.' . $tienda_id;

        if (request()->attributes->has($clave)) {
            return request()->attributes->get($clave);
        }

        $carrito = $this->contenido($usuario->id, $tienda_id);
        request()->attributes->set($clave, $carrito);

        return $carrito;
    }

    //consultar productos con precios y existencias actuales
    public function contenido(int $user_id, int $tienda_id): array
    {
        $items = DB::table('carritos as c')
            ->join('carrito_items as ci', 'ci.carrito_id', '=', 'c.id')
            ->join('variantes_productos as v', 'v.id', '=', 'ci.variante_id')
            ->join('productos as p', 'p.id', '=', 'v.producto_id')
            ->join('tiendas as t', 't.id', '=', 'c.tienda_id')
            ->leftJoin('categorias as cat', 'cat.id', '=', 'p.categoria_id')
            ->leftJoin('disciplinas as d', 'd.id', '=', 'p.disciplina_id')
            ->leftJoin('tallas as ta', 'ta.id', '=', 'v.talla_id')
            ->leftJoin('colores as co', 'co.id', '=', 'v.color_id')
            ->leftJoin('inventarios as i', function ($join) {
                $join->on('i.variante_id', '=', 'v.id')->on('i.tienda_id', '=', 'c.tienda_id');
            })
            ->where('c.user_id', $user_id)->where('c.tienda_id', $tienda_id)
            ->orderBy('v.id')
            ->select([
                'v.id as variante_id', 'p.id as producto_id', 't.id as tienda_id',
                't.nombre as tienda_nombre', 'p.nombre', 'cat.nombre as categoria',
                'd.nombre as disciplina', 'ta.nombre as talla', 'co.nombre as color',
                'p.precio', 'p.precio_oferta', 'p.imagen_mime', 'ci.cantidad'
            ])
            ->selectRaw('CASE WHEN v.activo = 1 AND p.activo = 1 AND t.activa = 1 THEN GREATEST(COALESCE(i.stock, 0) - COALESCE((SELECT SUM(a.cantidad) FROM apartados a WHERE a.variante_id = v.id AND a.tienda_id = c.tienda_id AND a.user_id <> c.user_id AND a.estado = ? AND a.fecha_expiracion > ?), 0), 0) ELSE 0 END as stock_max', ['ACTIVO', now()])
            ->selectSub(function ($q) {
                $q->from('imagenes_producto as im')->select('im.ruta')->whereColumn('im.producto_id', 'p.id')->where('im.es_principal', true)->orderBy('im.id')->limit(1);
            }, 'ruta_imagen')
            ->get();

        $resultado = [];

        foreach ($items as $item) {
            $imagen = asset('img/productos/no-disponible.jpg');

            if ($url = ImagenProductoService::urlArchivo($item->ruta_imagen, true)) {
                $imagen = $url;
            } elseif (!empty($item->imagen_mime)) {
                $imagen = route('productos.imagen', $item->producto_id);
            } elseif ($item->ruta_imagen && is_file(public_path($item->ruta_imagen))) {
                $imagen = ImagenProductoService::urlConMiniatura($item->ruta_imagen, true);
            }

            $resultado[$item->variante_id] = [
                'variante_id' => (int) $item->variante_id,
                'producto_id' => (int) $item->producto_id,
                'tienda_id' => (int) $item->tienda_id,
                'tienda_nombre' => $item->tienda_nombre,
                'nombre' => $item->nombre,
                'categoria' => ($item->categoria ?? 'Deportes') . ' · ' . ($item->disciplina ?? ''),
                'talla' => $item->talla ?? 'Única',
                'color' => $item->color ?? 'Estándar',
                'precio' => (float) ($item->precio_oferta ?? $item->precio),
                'precio_original' => $item->precio_oferta !== null ? (float) $item->precio : null,
                'cantidad' => (int) $item->cantidad,
                'stock_max' => (int) $item->stock_max,
                'disponible' => $item->stock_max >= $item->cantidad,
                'imagen' => $imagen
            ];
        }

        return $resultado;
    }

    //agregar variante
    public function agregar(int $user_id, int $tienda_id, int $variante_id, int $cantidad): array
    {
        return DB::transaction(function () use ($user_id, $tienda_id, $variante_id, $cantidad) {
            $this->bloquearUsuario($user_id);

            $carrito = Carrito::firstOrCreate(['user_id' => $user_id, 'tienda_id' => $tienda_id], ['estado' => 'activo']);
            $item = $carrito->items()->where('variante_id', $variante_id)->first();
            $nuevaCantidad = (int) ($item?->cantidad ?? 0) + $cantidad;

            if ($cantidad < 1) $this->error('La cantidad debe ser mayor que cero.');

            $this->validarExistencias($tienda_id, $variante_id, $nuevaCantidad, $user_id);
            $carrito->items()->updateOrCreate(['variante_id' => $variante_id], ['cantidad' => $nuevaCantidad]);

            return $this->contenido($user_id, $tienda_id);
        }, 3);
    }

    //modificar cantidad
    public function actualizar(int $user_id, int $tienda_id, int $variante_id, int $cantidad): array
    {
        return DB::transaction(function () use ($user_id, $tienda_id, $variante_id, $cantidad) {
            $this->bloquearUsuario($user_id);

            $carrito = Carrito::where('user_id', $user_id)->where('tienda_id', $tienda_id)->first();
            $item = $carrito?->items()->where('variante_id', $variante_id)->first();

            if (!$item) $this->error('El artículo no está en el carrito.');

            $this->validarExistencias($tienda_id, $variante_id, $cantidad, $user_id);
            $item->update(['cantidad' => $cantidad]);

            return $this->contenido($user_id, $tienda_id);
        }, 3);
    }

    //eliminar articulo
    public function eliminar(int $user_id, int $tienda_id, int $variante_id): array
    {
        return DB::transaction(function () use ($user_id, $tienda_id, $variante_id) {
            $this->bloquearUsuario($user_id);

            $carrito = Carrito::where('user_id', $user_id)->where('tienda_id', $tienda_id)->first();
            $carrito?->items()->where('variante_id', $variante_id)->delete();

            return $this->contenido($user_id, $tienda_id);
        }, 3);
    }

    //vaciar exclusivamente el carrito de la sucursal
    public function vaciar(int $user_id, int $tienda_id): void
    {
        DB::transaction(function () use ($user_id, $tienda_id) {
            $this->bloquearUsuario($user_id);

            $carrito = Carrito::where('user_id', $user_id)->where('tienda_id', $tienda_id)->first();
            $carrito?->items()->delete();
        }, 3);
    }

    //serializar operaciones del mismo cliente
    public function bloquearUsuario(int $user_id): void
    {
        $usuario = User::whereKey($user_id)->lockForUpdate()->firstOrFail();

        if (!$usuario->activo || $usuario->role?->nombre !== 'Cliente') {
            abort(403, 'Esta cuenta no puede realizar compras.');
        }
    }

    //validacion para carrito y checkout
    public function validarExistencias(int $tienda_id, int $variante_id, int $cantidad, ?int $usuario_id = null): void
    {
        if ($cantidad < 1 || $cantidad > 2147483647) $this->error('La cantidad seleccionada no es válida.');

        $variante = VarianteProducto::whereKey($variante_id)->where('activo', true)->whereHas('producto', fn($q) => $q->where('activo', true))->first();

        if (!$variante || !Tienda::whereKey($tienda_id)->where('activa', true)->exists()) {
            $this->error('El producto seleccionado no está disponible.');
        }

        $stock = app(InventarioService::class)->stockDisponible($variante_id, $tienda_id, $usuario_id ?? Auth::id());

        if ($cantidad > $stock) {
            $this->error("Stock insuficiente. Solo hay {$stock} unidades disponibles.");
        }
    }

    public function resumen(array $carrito): array
    {
        $unidades = 0;
        $subtotal = 0.0;

        foreach ($carrito as $item) {
            $unidades += $item['cantidad'];
            $subtotal += $item['precio'] * $item['cantidad'];
        }

        $subtotal = round($subtotal, 2);
        $isv = round($subtotal * 0.15, 2);

        return ['unidades' => $unidades, 'subtotal' => $subtotal, 'isv' => $isv, 'total' => round($subtotal + $isv, 2)];
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['carrito' => $mensaje]);
    }
}
