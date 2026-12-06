<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Disciplina;
use App\Models\Marca;
use App\Models\Producto;
use App\Services\SucursalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    public function index(SucursalService $sucursales)
    {
        $tienda_id = $sucursales->id();
        $productos = Producto::disponibleEnSucursal($tienda_id);

        return view('tienda.catalogo', [
            'generos' => ['Hombre', 'Mujer', 'Unisex'],
            'marcas' => Marca::where('activa', true)->whereIn('id', (clone $productos)->select('marca_id'))->orderBy('nombre')->pluck('nombre'),
            'categorias' => Categoria::whereIn('id', (clone $productos)->select('categoria_id'))->orderBy('nombre')->pluck('nombre'),
            'disciplinas' => Disciplina::whereIn('id', (clone $productos)->select('disciplina_id'))->orderBy('nombre')->pluck('nombre'),
        ]);
    }

    public function listado(Request $request, SucursalService $sucursales): JsonResponse
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'marca' => 'nullable|string|max:100',
            'categoria' => 'nullable|string|max:100',
            'disciplina' => 'nullable|string|max:100',
            'genero' => 'nullable|in:Hombre,Mujer,Unisex',
            'precio_min' => 'nullable|numeric|min:0',
            'precio_max' => 'nullable|numeric|min:0',
            'ofertas' => 'nullable|boolean',
            'orden' => 'nullable|in:recientes,precio_asc,precio_desc,nombre',
            'page' => 'nullable|integer|min:1',
        ]);

        $consulta = Producto::select([
            'id', 'marca_id', 'categoria_id', 'disciplina_id',
            'nombre', 'imagen_mime', 'modelo_3d',
            'genero', 'precio', 'precio_oferta', 'destacado', 'activo',
        ])
        ->with(['marca', 'imagenPrincipal'])
        ->disponibleEnSucursal($sucursales->id());

        if (!empty($filtros['q'])) {
            $tienda_id = $sucursales->id();
            $palabras = preg_split('/\s+/u', trim($filtros['q']), -1, PREG_SPLIT_NO_EMPTY);

            foreach ($palabras as $palabra) {
                $termino = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $palabra) . '%';

                $consulta->where(function ($q) use ($termino, $tienda_id) {
                    $q->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino])
                        ->orWhereHas('marca', fn($m) => $m->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]))
                        ->orWhereHas('categoria', fn($c) => $c->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]))
                        ->orWhereHas('disciplina', fn($d) => $d->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]))
                        ->orWhereHas('variantes', function ($v) use ($termino, $tienda_id) {
                            $v->where('activo', true)
                                ->whereHas('inventarios', fn($i) => $i->where('tienda_id', $tienda_id)->where('stock', '>', 0))
                                ->where(function ($variante) use ($termino) {
                                    $variante->whereRaw("sku COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino])
                                        ->orWhereHas('talla', fn($t) => $t->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]))
                                        ->orWhereHas('color', fn($c) => $c->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]));
                                });
                        });
                });
            }
        }

        if (!empty($filtros['marca'])) {
            $consulta->whereHas('marca', fn ($marca) => $marca->where('nombre', $filtros['marca']));
        }

        if (!empty($filtros['categoria'])) {
            $nombresCategoria = $filtros['categoria'] === 'Accesorios'
                ? ['Accesorios', 'Gorras', 'Mochilas', 'Medias', 'Guantes', 'Protecciones', 'Toallas', 'Botellas y termos']
                : [$filtros['categoria']];

            $consulta->whereHas('categoria', fn ($categoria) => $categoria->whereIn('nombre', $nombresCategoria));
        }

        if (!empty($filtros['disciplina'])) {
            $consulta->whereHas('disciplina', fn ($disciplina) => $disciplina->where('nombre', $filtros['disciplina']));
        }

        if (!empty($filtros['genero'])) {
            $generos = $filtros['genero'] === 'Unisex' ? ['Unisex'] : [$filtros['genero'], 'Unisex'];
            $consulta->whereIn('genero', $generos);
        }

        if (isset($filtros['precio_min'])) {
            $consulta->whereRaw('COALESCE(precio_oferta, precio) >= ?', [$filtros['precio_min']]);
        }

        if (isset($filtros['precio_max'])) {
            $consulta->whereRaw('COALESCE(precio_oferta, precio) <= ?', [$filtros['precio_max']]);
        }

        if (!empty($filtros['ofertas'])) {
            $consulta->whereNotNull('precio_oferta');
        }

        switch ($filtros['orden'] ?? 'recientes') {
            case 'precio_asc':
                $consulta->orderByRaw('COALESCE(precio_oferta, precio) asc');
                break;
            case 'precio_desc':
                $consulta->orderByRaw('COALESCE(precio_oferta, precio) desc');
                break;
            case 'nombre':
                $consulta->orderBy('nombre');
                break;
            default:
                $consulta->orderByDesc('destacado')->orderByDesc('id');
        }

        $consulta->orderBy('id');

        $pagina = $consulta->paginate(12);

        return response()->json([
            'productos' => $pagina->getCollection()
                ->map(fn (Producto $producto) => $this->formatear($producto))
                ->values(),
            'pagina' => $pagina->currentPage(),
            'ultima' => $pagina->lastPage(),
            'total' => $pagina->total(),
        ]);
    }

    public function sugerencias(Request $request, SucursalService $sucursales): JsonResponse
    {
        $datos = $request->validate(['q' => 'required|string|min:2|max:100']);
        $tienda_id = $sucursales->id();

        $consulta = Producto::query()
            ->join('marcas as m', 'm.id', '=', 'productos.marca_id')
            ->disponibleEnSucursal($tienda_id);

        $palabras = preg_split('/\s+/u', trim($datos['q']), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($palabras as $palabra) {
            $termino = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $palabra) . '%';

            $consulta->where(function ($q) use ($termino, $tienda_id) {
                $q->whereRaw("productos.nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino])
                    ->orWhereRaw("m.nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino])
                    ->orWhereHas('categoria', fn($c) => $c->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]))
                    ->orWhereHas('disciplina', fn($d) => $d->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]))
                    ->orWhereHas('variantes', function ($v) use ($termino, $tienda_id) {
                        $v->where('activo', true)->whereHas('inventarios', fn($i) => $i->where('tienda_id', $tienda_id)->where('stock', '>', 0))
                            ->where(function ($variante) use ($termino) {
                                $variante->whereRaw("sku COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino])
                                    ->orWhereHas('talla', fn($t) => $t->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]))
                                    ->orWhereHas('color', fn($c) => $c->whereRaw("nombre COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'", [$termino]));
                            });
                    });
            });
        }

        $productos = $consulta
            ->select(['productos.id', 'productos.nombre', 'm.nombre as marca'])
            ->selectRaw('COUNT(*) OVER () AS total_coincidencias')
            ->orderBy('productos.nombre')->orderBy('productos.id')
            ->limit(6)->get();

        return response()->json([
            'productos' => $productos->map(fn($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'marca' => $p->marca,
                'url' => route('productos.show', $p->id)
            ])->values(),
            'total' => (int) ($productos->first()?->total_coincidencias ?? 0)
        ]);
    }

    private function formatear(Producto $producto): array
    {
        $urlImagen = $producto->url_miniatura;

        return [
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'marca' => $producto->marca->nombre,
            'precio' => number_format($producto->precio, 2),
            'precio_oferta' => $producto->precio_oferta !== null ? number_format($producto->precio_oferta, 2) : null,
            'imagen' => $urlImagen ?? asset('img/productos/no-disponible.jpg'),
            'tiene_imagen' => $urlImagen !== null,
            'tiene_3d' => !empty($producto->modelo_3d),
            'url' => route('productos.show', $producto->id),
        ];
    }
}