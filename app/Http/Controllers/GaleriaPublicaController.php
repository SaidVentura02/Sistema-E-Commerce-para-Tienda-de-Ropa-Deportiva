<?php

namespace App\Http\Controllers;

use App\Models\ImagenProducto;
use App\Services\ImagenProductoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GaleriaPublicaController extends Controller
{
    public function show(Request $request, int $foto)
    {
        $imagen = ImagenProducto::whereKey($foto)->where('es_principal', false)->where('orden','>',0)
            ->whereHas('producto',fn ($q)=>$q->where('activo',true))->firstOrFail();
        $mini = $request->boolean('mini');
        if ($url = ImagenProductoService::urlArchivo($imagen->ruta,$mini)) {
            return redirect()->to($url)->header('Cache-Control','no-cache');
        }
        if (preg_match('~^img/productos/[a-z0-9_.-]+\\.(jpg|jpeg|png|webp)$~iD', $imagen->ruta)) {
            $directorio = realpath(public_path('img/productos'));
            $archivo = realpath(public_path($imagen->ruta));
            if ($directorio && $archivo && is_file($archivo) && dirname($archivo) === $directorio) {
                return redirect()->to(ImagenProductoService::urlConMiniatura($imagen->ruta,$mini))->header('Cache-Control','no-cache');
            }
        }
        $meta = DB::table('galeria_binarios')->where('imagen_id',$imagen->id)->first(['mime','sha256']);
        abort_unless($meta && in_array($meta->mime,['image/jpeg','image/png','image/webp'],true),404);
        $contenido = $mini ? DB::table('galeria_binarios')->where('imagen_id',$imagen->id)->value('miniatura') : null;
        $mime = $contenido ? 'image/webp' : $meta->mime;
        $contenido ??= DB::table('galeria_binarios')->where('imagen_id',$imagen->id)->value('contenido');
        abort_unless(is_string($contenido) && strlen($contenido)>0,404);
        return response($contenido)->header('Content-Type',$mime)->header('X-Content-Type-Options','nosniff')->header('Cache-Control','public, max-age=300');
    }
}
