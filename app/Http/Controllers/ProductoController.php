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
            'variantes' => fn($q) => $q->where('activo', true)->withSum(['inventarios as stock_sucursal' => fn($i) => $i->where('tienda_id', $tienda_id)], 'stock')->withSum(['apartados as stock_reservado' => fn($a) => $a->where('tienda_id', $tienda_id)->where('estado','ACTIVO')->where('fecha_expiracion','>',now())], 'cantidad')->with(['talla', 'color']),
        ])
        ->where('activo', true)
        ->findOrFail($id);
        foreach ($producto->variantes as $variante) {
            $variante->stock = max(0, (int) $variante->stock_sucursal - (int) $variante->stock_reservado);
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

        $galeria = $this->construirGaleria($producto);

        return view('tienda.producto', compact('producto', 'tallas', 'colores', 'galeria'));
    }

    private function construirGaleria(Producto $producto): \Illuminate\Support\Collection
    {
        $galeria = collect();
        $principal = $producto->url_imagen;

        if ($principal) {
            $galeria->push([
                'url' => $principal,
                'miniatura' => $producto->url_miniatura ?? $principal,
            ]);
        }

        // Las fotos anteriores que fueron sustituidas tienen orden 0.
        foreach ($producto->imagenes->sortBy('orden') as $imagen) {
            if ($imagen->es_principal || $imagen->orden <= 0 || !$imagen->ruta) {
                continue;
            }

            $ruta = $imagen->ruta;
            $url = ImagenProductoService::urlArchivo($ruta);
            $miniatura = $url ? ImagenProductoService::urlArchivo($ruta, true) : null;

            // Las fotos adicionales compartidas por Git se sirven desde public/img/productos.
            if (!$url && preg_match('~^img/productos/[^/\\\\]+\.(jpg|jpeg|png|webp)$~iD', $ruta)) {
                $directorio = realpath(public_path('img/productos'));
                $archivo = realpath(public_path($ruta));

                if ($directorio && $archivo && is_file($archivo)
                    && dirname($archivo) === $directorio) {
                    $url = asset($ruta);
                    $miniatura = ImagenProductoService::urlConMiniatura($ruta, true);
                }
            }

            // Si la copia física no está presente, la fotografía nueva se recupera de TiDB.
            if (!$url && ImagenProductoService::rutaControlada($ruta)) {
                $url = route('galeria.foto', ['foto' => $imagen->id]);
                $miniatura = route('galeria.foto', ['foto' => $imagen->id, 'mini' => 1]);
            }
            if ($url) {
                $galeria->push([
                    'url' => $url,
                    'miniatura' => $miniatura ?? $url,
                ]);
            }
        }

        return $galeria->unique('url')->values();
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
        if ($ruta && preg_match('~^img/productos/[a-z0-9_.-]+\.(jpg|jpeg|png|webp)$~iD', $ruta)) {
            $directorio = realpath(public_path('img/productos'));
            $archivo = realpath(public_path($ruta));
            if ($directorio && $archivo && is_file($archivo) && dirname($archivo) === $directorio) {
                return response()->file($archivo, ['X-Content-Type-Options' => 'nosniff']);
            }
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
