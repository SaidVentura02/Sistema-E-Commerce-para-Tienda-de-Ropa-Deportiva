<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Disciplina;
use App\Models\Marca;
use App\Models\Producto;
use App\Services\SucursalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ImagenProducto;
use App\Models\Talla;

class CatalogoController extends Controller
{
    public function index(SucursalService $sucursales)
    {
        $tienda_id = $sucursales->id();
        $productos = Producto::disponibleEnSucursal($tienda_id);

        $marcas = Marca::query()
            ->where('activa', true)
            ->whereIn('id', (clone $productos)->select('marca_id'))
            ->selectRaw('? as tipo, nombre, id as valor', ['marcas'])
            ->toBase();

        $categorias = Categoria::query()
            ->whereIn('id', (clone $productos)->select('categoria_id'))
            ->selectRaw('? as tipo, nombre, id as valor', ['categorias'])
            ->toBase();

        $disciplinas = Disciplina::query()
            ->whereIn('id', (clone $productos)->select('disciplina_id'))
            ->selectRaw('? as tipo, nombre, id as valor', ['disciplinas'])
            ->toBase();

        $tallas = Talla::query()
            ->whereHas('variantes', function ($v) use ($tienda_id) {
                $v->where('activo', true)
                    ->whereHas('producto', function ($p) {
                        $p->where('activo', true);
                    })
                    ->whereHas('inventarios', function ($i) use ($tienda_id) {
                        $i->where('tienda_id', $tienda_id)
                            ->where('stock', '>', 0);
                    });
            })
            ->selectRaw('? as tipo, nombre, MIN(id) as valor', ['tallas'])
            ->groupBy('nombre')
            ->toBase();   

        $consulta = $marcas
            ->unionAll($categorias)
            ->unionAll($disciplinas)
            ->unionAll($tallas);

        $filtros = DB::query()
            ->fromSub($consulta, 'filtros')
            ->orderBy('nombre')
            ->get()
            ->groupBy('tipo');

        return view('tienda.catalogo', [
            'generos' => ['Hombre', 'Mujer', 'Unisex'],
            'marcas' => $filtros->get('marcas', collect())
                ->pluck('nombre')->all(),
            'categorias' => $filtros->get('categorias', collect())
                ->pluck('nombre')->all(),
            'disciplinas' => $filtros->get('disciplinas', collect())
                ->pluck('nombre')->all(),
            'tallas' => $filtros->get('tallas', collect())
                ->map(fn ($fila) => [
                    'id' => (int) $fila->valor,
                    'nombre' => $fila->nombre,
                ])
                ->values()
                ->all(),                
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
            'talla_id' => 'nullable|integer|min:1',
        ]);

        $consulta = Producto::select([
            'id', 'marca_id', 'categoria_id', 'disciplina_id',
            'nombre', 'imagen_mime', 'modelo_3d',
            'genero', 'precio', 'precio_oferta', 'destacado', 'activo',
        ])
        ->addSelect([
            'marca_nombre' => Marca::query()
                ->select('nombre')
                ->whereColumn('marcas.id', 'productos.marca_id')
                ->limit(1),

            'imagen_ruta' => ImagenProducto::query()
                ->select('ruta')
                ->whereColumn(
                    'imagenes_producto.producto_id',
                    'productos.id'
                )
                ->where('es_principal', true)
                ->orderBy('id')
                ->limit(1),
        ])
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


        if (!empty($filtros['talla_id'])) {
            $tienda_id = $sucursales->id();

            $consulta->whereHas('variantes', function ($v) use (
                $filtros,
                $tienda_id
            ) {
                $v->where('activo', true)
                    ->whereIn('talla_id', Talla::query()
                        ->select('id')
                        ->whereIn('nombre', Talla::query()
                            ->select('nombre')
                            ->where('id', $filtros['talla_id'])
                        )
                    )
                    ->whereHas('inventarios', function ($i) use ($tienda_id) {
                        $i->where('tienda_id', $tienda_id)
                            ->where('stock', '>', 0);
                    });
            });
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
        $producto->setRelation(
            'imagenPrincipal',
            $producto->imagen_ruta !== null
                ? new ImagenProducto([
                    'ruta' => $producto->imagen_ruta,
                ])
                : null
        );

        $urlImagen = $producto->url_miniatura;

        return [
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'marca' => $producto->marca_nombre,
            'precio' => number_format($producto->precio, 2),
            'precio_oferta' => $producto->precio_oferta !== null
                ? number_format($producto->precio_oferta, 2)
                : null,
            'imagen' => $urlImagen
                ?? asset('img/productos/no-disponible.jpg'),
            'tiene_imagen' => $urlImagen !== null,
            'tiene_3d' => !empty($producto->modelo_3d),
            'url' => route('productos.show', $producto->id),
        ];
    }
}