<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarVarianteRequest;
use App\Http\Requests\ProductoImagenRequest;
use App\Http\Requests\ProductoModelo3DRequest;
use App\Http\Requests\ProductoRequest;
use App\Http\Requests\VarianteRequest;
use App\Models\Producto;
use App\Models\Marca;
use App\Models\Categoria;
use App\Models\Disciplina;
use App\Models\Tienda;
use App\Models\Talla;
use App\Models\Color;
use App\Models\VarianteProducto;
use App\Models\Configuracion;
use App\Services\ImagenProductoService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductoController extends Controller
{
    private const CAMPOS = [
        'id', 'tienda_id', 'marca_id', 'categoria_id', 'disciplina_id',
        'nombre', 'slug', 'descripcion', 'imagen_mime', 'modelo_3d',
        'genero', 'precio', 'precio_oferta', 'destacado', 'activo',
        'created_at', 'updated_at'
    ];

    public function index()
    {
        return view('admin.productos.index');
    }

    public function listado()
    {
        $stockMinimo = Configuracion::stockMinimo();

        $productos = Producto::select(self::CAMPOS)
            ->with(['marca:id,nombre', 'categoria:id,nombre', 'disciplina:id,nombre', 'tienda:id,nombre', 'imagenPrincipal', 'variantes:id,producto_id,activo,stock', 'variantes.inventarios:id,variante_id,tienda_id,stock'])
            ->withSum(['variantes as stock_total' => fn($q) => $q->where('activo', true)], 'stock')
            ->withCount([
                'variantes',
                'proveedores',
                'variantes as variantes_activas_count' => fn($q) => $q->where('activo', true),
                'variantes as variantes_agotadas_count' => fn($q) => $q->criticas(0),
                'variantes as variantes_bajas_count' => fn($q) => $q->criticas($stockMinimo)->where('stock', '>', 0)
            ])
            ->orderBy('nombre')
            ->get();

        $tiendas = Tienda::get(['id', 'nombre', 'activa'])->keyBy('id');

        $productos->each(function ($producto) use ($stockMinimo, $tiendas) {
            $distribucion = [];

            foreach ($producto->variantes as $variante) {
                foreach ($variante->inventarios as $inventario) {
                    $tiendaId = $inventario->tienda_id;
                    $tienda = $tiendas->get($tiendaId);

                    if (!isset($distribucion[$tiendaId])) {
                        $distribucion[$tiendaId] = [
                            'tienda_id' => $tiendaId,
                            'nombre' => $tienda?->nombre,
                            'stock_total' => 0,
                            'variantes_count' => 0,
                            'variantes_activas_count' => 0,
                            'variantes_agotadas_count' => 0,
                            'variantes_bajas_count' => 0,
                        ];
                    }

                    $distribucion[$tiendaId]['variantes_count']++;

                    if (!$variante->activo) continue;

                    $distribucion[$tiendaId]['variantes_activas_count']++;
                    $distribucion[$tiendaId]['stock_total'] += (int) $inventario->stock;

                    if (!$producto->activo || !$tienda?->activa) continue;

                    if ((int) $inventario->stock === 0) {
                        $distribucion[$tiendaId]['variantes_agotadas_count']++;
                    } elseif ($inventario->stock <= $stockMinimo) {
                        $distribucion[$tiendaId]['variantes_bajas_count']++;
                    }
                }
            }

            $producto->distribucion = array_values($distribucion);
            $producto->stock_total = (int) $producto->stock_total;
            $producto->url_imagen = $producto->url_imagen ?? asset('img/productos/no-disponible.jpg');
            $producto->unsetRelation('variantes');
        });

        return response()->json(['stock_minimo' => $stockMinimo, 'productos' => $productos]);
    }

    public function show(Producto $producto)
    {
        $producto = Producto::select(self::CAMPOS)
            ->with(['marca:id,nombre', 'categoria:id,nombre', 'disciplina:id,nombre', 'tienda:id,nombre', 'imagenPrincipal', 'imagenes'])
            ->withCount(['variantes', 'proveedores'])
            ->findOrFail($producto->id);

        $producto->url_imagen = $producto->url_imagen ?? asset('img/productos/no-disponible.jpg');

        return response()->json($producto);
    }

    public function catalogos()
    {
        return response()->json([
            'marcas' => Marca::orderBy('nombre')->get(['id', 'nombre', 'activa']),
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre']),
            'disciplinas' => Disciplina::orderBy('nombre')->get(['id', 'nombre']),
            'tiendas' => Tienda::orderBy('nombre')->get(['id', 'nombre', 'activa']),
            'tallas' => Talla::orderBy('tipo')->orderBy('orden')->get(['id', 'nombre', 'tipo']),
            'colores' => Color::orderBy('nombre')->get(['id', 'nombre', 'codigo_hex']),
            'generos' => ['Hombre', 'Mujer', 'Unisex'],
            'stock_minimo' => Configuracion::stockMinimo()
        ]);
    }

    public function store(ProductoRequest $request)
    {
        $datos = $request->validated();
        $datos['slug'] = $this->generarSlug($datos['nombre']);
        $datos['destacado'] = $datos['destacado'] ?? false;
        $datos['activo'] = false;

        $producto = Producto::create($datos);

        return response()->json(['message' => 'Producto registrado correctamente.', 'producto' => $producto], 201);
    }

    public function update(ProductoRequest $request, Producto $producto)
    {
        $datos = $request->validated();

        DB::transaction(function () use ($producto, $datos) {
            $producto = Producto::lockForUpdate()->findOrFail($producto->id);

            if ((int) $datos['tienda_id'] !== (int) $producto->tienda_id) {
                throw ValidationException::withMessages(['tienda_id' => 'La sucursal debe gestionarse mediante el inventario.']);
            }

            if ((int) $datos['marca_id'] !== (int) $producto->marca_id && $producto->proveedores()->exists()) {
                throw ValidationException::withMessages(['marca_id' => 'No puede cambiar la marca de un producto con proveedores asociados.']);
            }

            $producto->update($datos);
        });

        return response()->json(['message' => 'Producto actualizado correctamente.']);
    }

    public function cambiarEstado(Request $request, Producto $producto)
    {
        $datos = $request->validate(['activo' => ['required', 'boolean']]);

        DB::transaction(function () use ($producto, $datos) {
            $producto = Producto::lockForUpdate()->findOrFail($producto->id);

            if ($datos['activo']) {
                if (!$producto->tienda()->where('activa', true)->exists()) {
                    throw ValidationException::withMessages(['activo' => 'La sucursal del producto se encuentra inactiva.']);
                }

                if (!$producto->marca()->where('activa', true)->exists()) {
                    throw ValidationException::withMessages(['activo' => 'La marca del producto se encuentra inactiva.']);
                }

                if (!$producto->variantes()->where('activo', true)->exists()) {
                    throw ValidationException::withMessages(['activo' => 'Debe registrar al menos una variante activa antes de activar el producto.']);
                }
            }

            $producto->update($datos);
        });

        return response()->json(['message' => $datos['activo'] ? 'Producto activado correctamente.' : 'Producto desactivado correctamente.']);
    }

    public function variantes(Producto $producto)
    {
        $stockMinimo = Configuracion::stockMinimo();
        $variantes = $producto->variantes()
            ->with(['talla:id,nombre,tipo', 'color:id,nombre,codigo_hex', 'inventarios:id,variante_id,tienda_id,stock', 'inventarios.tienda:id,nombre,activa'])
            ->orderBy('stock')
            ->orderBy('id')
            ->get();

        $variantes->each(function ($variante) use ($stockMinimo, $producto) {
            $variante->alerta_stock = match (true) {
                !$producto->activo => 'producto_inactivo',
                !$variante->activo => 'inactiva',
                $variante->stock <= 0 => 'agotada',
                $variante->stock <= $stockMinimo => 'bajo',
                default => 'disponible'
            };
        });

        return response()->json(['stock_minimo' => $stockMinimo, 'variantes' => $variantes]);
    }

    public function guardarVariante(VarianteRequest $request, Producto $producto)
    {
        $datos = $request->validated();

        $datos['stock'] = 0;
        $datos['activo'] = true;

        $variante = DB::transaction(function () use ($producto, $datos) {
            $variante = $producto->variantes()->create($datos);
            $variante->inventarios()->create(['tienda_id' => $producto->tienda_id, 'stock' => 0]);

            return $variante;
        });
        return response()->json(['message' => 'Variante registrada correctamente.', 'variante' => $variante], 201);
    }

    public function actualizarVariante(ActualizarVarianteRequest $request, Producto $producto, VarianteProducto $variante)
    {
        abort_unless((int) $variante->producto_id === (int) $producto->id, 404);

        $datos = $request->validated();

        $variante->update($datos);

        return response()->json(['message' => 'Variante actualizada correctamente.', 'variante' => $variante]);
    }

    public function cambiarEstadoVariante(Request $request, Producto $producto, VarianteProducto $variante)
    {
        abort_unless((int) $variante->producto_id === (int) $producto->id, 404);

        $datos = $request->validate(['activo' => ['required', 'boolean']]);

        DB::transaction(function () use ($producto, $variante, $datos) {
            $producto = Producto::lockForUpdate()->findOrFail($producto->id);
            $variante = $producto->variantes()->lockForUpdate()->findOrFail($variante->id);

            if (!$datos['activo'] && $producto->activo && $variante->activo) {
                $otrasActivas = $producto->variantes()->where('id', '!=', $variante->id)->where('activo', true)->exists();

                if (!$otrasActivas) {
                    throw ValidationException::withMessages(['activo' => 'No puede desactivar la última variante activa de un producto publicado. Desactive primero el producto.']);
                }
            }

            $variante->update($datos);
        });

        return response()->json(['message' => $datos['activo'] ? 'Variante activada correctamente.' : 'Variante desactivada correctamente.']);
    }

    public function proveedores(Producto $producto)
    {
        $proveedores = $producto->proveedores()
            ->orderBy('proveedores.nombre')
            ->get(['proveedores.id', 'proveedores.nombre', 'proveedores.telefono', 'proveedores.correo', 'proveedores.activo']);

        return response()->json($proveedores);
    }

    public function multimedia(Producto $producto)
    {
        $producto = Producto::select('id', 'nombre', 'imagen_mime', 'modelo_3d', 'updated_at')->with('imagenPrincipal')->findOrFail($producto->id);

        return response()->json([
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'url_imagen' => $producto->url_imagen ?? asset('img/productos/no-disponible.jpg'),
            'modelo_3d' => $producto->modelo_3d,
            'url_modelo_3d' => $producto->modelo_3d && is_file(public_path($producto->modelo_3d)) ? asset($producto->modelo_3d) : null
        ]);
    }

    public function guardarImagen(ProductoImagenRequest $request, Producto $producto, ImagenProductoService $imagenes)
    {
        $url = $imagenes->guardar($producto, $request->file('imagen'));
        return response()->json([
            'message' => 'Imagen del producto actualizada correctamente.',
            'url_imagen' => $url
        ]);
    }

    public function guardarModelo3D(ProductoModelo3DRequest $request, Producto $producto)
    {
        abort_unless(config('sportcenter.permitir_carga_glb', false), 403, 'La carga de GLB está deshabilitada por la política de archivos.');
        $archivo = $request->file('modelo_3d');
        $cabecera = file_get_contents($archivo->getRealPath(), false, null, 0, 12);
        if ($cabecera === false || strlen($cabecera) !== 12 || substr($cabecera, 0, 4) !== 'glTF') {
            throw ValidationException::withMessages(['modelo_3d' => 'El archivo no contiene un modelo GLB válido.']);
        }
        $datos = unpack('Vversion/Vlongitud', substr($cabecera, 4));
        if ($datos['version'] !== 2 || $datos['longitud'] !== $archivo->getSize()) {
            throw ValidationException::withMessages(['modelo_3d' => 'El modelo GLB está dañado o utiliza una versión incompatible.']);
        }
        $nombre = 'producto-' . $producto->id . '-' . Str::uuid() . '.glb';
        $ruta = $archivo->storeAs('modelos-3d', $nombre, 'public');
        if (!$ruta) {
            throw ValidationException::withMessages(['modelo_3d' => 'No se pudo almacenar el modelo 3D.']);
        }
        try {
            $producto->update(['modelo_3d' => 'storage/' . $ruta]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($ruta);
            throw $e;
        }
        return response()->json([
            'message' => 'Modelo 3D actualizado correctamente.',
            'modelo_3d' => $producto->modelo_3d,
            'url_modelo_3d' => asset($producto->modelo_3d)
        ]);
    }

    public function retirarModelo3D(Producto $producto)
    {
        $producto->update(['modelo_3d' => null]);

        return response()->json([
            'message' => 'Modelo 3D retirado correctamente.'
        ]);
    }

    private function generarSlug(string $nombre): string
    {
        $base = substr(Str::slug($nombre), 0, 150) ?: 'producto';
        $slug = $base;
        $numero = 2;

        while (Producto::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $numero++;
        }

        return $slug;
    }
}
