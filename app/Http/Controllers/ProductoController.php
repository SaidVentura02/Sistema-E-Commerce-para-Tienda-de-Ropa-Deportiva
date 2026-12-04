<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\VarianteProducto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function show($id)
    {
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
            'variantes.talla',
            'variantes.color',
        ])
        ->where('activo', true)
        ->findOrFail($id);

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
        $producto = Producto::select('id', 'imagen_blob', 'imagen_mime')->findOrFail($id);

        if (!empty($producto->imagen_blob)) {
            return response($producto->imagen_blob)
                ->header('Content-Type', $producto->imagen_mime ?: 'image/jpeg')
                ->header('Cache-Control', 'public, max-age=86400');
        }

        $imagenRelacion = $producto->imagenPrincipal()->first();
        if ($imagenRelacion && file_exists(public_path($imagenRelacion->ruta))) {
            return response()->file(public_path($imagenRelacion->ruta));
        }

        abort(404);
    }

    public function consultarStock(Request $request, $id)
    {
        $request->validate([
            'talla_id' => 'required|integer|exists:tallas,id',
            'color_id' => 'required|integer|exists:colores,id',
        ]);

        $producto = Producto::select('id', 'activo')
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
            'stock' => $variante->stock,
        ]);
    }
}