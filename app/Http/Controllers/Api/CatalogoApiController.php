<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiProductosRequest;
use App\Models\Categoria;
use App\Models\Disciplina;
use App\Models\Marca;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;

class CatalogoApiController extends Controller
{
    public function marcas(): JsonResponse
    {
        return response()->json(Marca::where('activa', true)->orderBy('nombre')->get(['id', 'nombre']));
    }

    public function categorias(): JsonResponse
    {
        return response()->json(Categoria::orderBy('nombre')->get(['id', 'nombre']));
    }

    public function disciplinas(): JsonResponse
    {
        return response()->json(Disciplina::orderBy('nombre')->get(['id', 'nombre']));
    }

    public function productos(ApiProductosRequest $request): JsonResponse
    {
        $filtros = $request->validated();

        $productos = Producto::select([
            'id', 'marca_id', 'categoria_id', 'disciplina_id',
            'nombre', 'imagen_mime', 'genero', 'precio', 'precio_oferta', 'activo',
        ])
            ->with(['marca:id,nombre', 'categoria:id,nombre', 'disciplina:id,nombre', 'imagenPrincipal'])
            ->disponibleEnSucursal((int) $filtros['tienda_id'])
            ->when($filtros['marca_id'] ?? null, fn($q, $id) => $q->where('marca_id', $id))
            ->when($filtros['categoria_id'] ?? null, fn($q, $id) => $q->where('categoria_id', $id))
            ->when($filtros['disciplina_id'] ?? null, fn($q, $id) => $q->where('disciplina_id', $id))
            ->orderBy('nombre')
            ->paginate(12)
            ->through(fn($producto) => [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'marca' => $producto->marca?->nombre,
                'categoria' => $producto->categoria?->nombre,
                'disciplina' => $producto->disciplina?->nombre,
                'genero' => $producto->genero,
                'precio' => $producto->precio,
                'precio_oferta' => $producto->precio_oferta,
                'url_imagen' => $producto->url_imagen ?? asset('img/productos/no-disponible.jpg'),
            ]);

        return response()->json($productos);
    }
}
