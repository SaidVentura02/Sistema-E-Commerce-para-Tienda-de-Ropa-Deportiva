<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Services\InventarioService;
use App\Services\ImagenProductoService;
use App\Services\SucursalService;
use App\Models\VarianteProducto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function show($id, SucursalService $sucursales)
    {
        $tienda_id = $sucursales->id();
        $producto = Producto::select([
            'id', 'tienda_id', 'marca_id', 'categoria_id', 'disciplina_id',
            'nombre', 'slug', 'descripcion', 'imagen_mime', 'modelo_3d',
            'genero', 'precio', 'precio_oferta', 'destacado', 'activo',
        ])
        ->with([
            'marca',
            'categoria',
            'disciplina',
            'imagenes',
            'imagenPrincipal',
            'variantes' => fn($q) => $q->where('activo', true)->withSum(['inventarios as stock_sucursal' => fn($i) => $i->where('tienda_id', $tienda_id)], 'stock')->with(['talla', 'color']),
        ])
        ->where('activo', true)
        ->findOrFail($id);
        foreach ($producto->variantes as $variante) {
            $variante->stock = (int) $variante->stock_sucursal;
        }

        $variantes = $producto->variantes
            ->where('activo', true);

        $tallas = $variantes
            ->pluck('talla')
            ->unique('id')
            ->sortBy('orden');

        $colores = $variantes
            ->pluck('color')
            ->unique('id');

        return view('tienda.producto', compact('producto', 'tallas', 'colores'));
    }

    public function imagen($id)
    {
        $producto = Producto::select('id', 'imagen_mime')->with('imagenPrincipal')->findOrFail($id);
        $ruta = $producto->imagenPrincipal?->ruta;
        if ($url = ImagenProductoService::urlArchivo($ruta)) {
            return redirect()->to($url)->header('Cache-Control', 'no-cache');
        }
        // Solo se consulta el binario antiguo cuando no existe una copia pública válida.
        if (in_array($producto->imagen_mime, ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'], true)) {
            $blob = Producto::whereKey($id)->value('imagen_blob');
            if (!empty($blob)) {
                return response($blob)
                    ->header('Content-Type', $producto->imagen_mime)
                    ->header('X-Content-Type-Options', 'nosniff')
                    ->header('Cache-Control', 'public, max-age=300');
            }
        }
        if ($ruta && is_file(public_path($ruta))) {
            return response()->file(public_path($ruta));
        }
        abort(404);
    }

    public function consultarStock(Request $request, $id)
    {
        $request->validate([
            'talla_id' => 'required|integer|exists:tallas,id',
            'color_id' => 'required|integer|exists:colores,id',
        ]);

        $producto = Producto::select('id', 'activo', 'tienda_id')
            ->where('activo', true)
            ->findOrFail($id);

        $variante = VarianteProducto::where('producto_id', $producto->id)
            ->where('talla_id', $request->talla_id)
            ->where('color_id', $request->color_id)
            ->where('activo', true)
            ->first();

        if (!$variante) {
            return response()->json([
                'existe' => false,
                'stock' => 0,
                'mensaje' => 'Esta combinacion no esta disponible.',
            ]);
        }

        return response()->json([
            'existe' => true,
            'variante_id' => $variante->id,
            'sku' => $variante->sku,
            'stock' => app(InventarioService::class)->stockDisponible($variante->id, app(SucursalService::class)->id()),
        ]);
    }
}