<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GaleriaFotoService
{
    private const TIPOS = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];

    public function guardar(Producto $producto, array $archivos): void
    {
        $preparadas = [];
        foreach ($archivos as $archivo) {
            $preparadas[] = $this->validar($archivo);
        }
        $escritos = [];
        $disco = Storage::disk('public');
        try {
            DB::transaction(function () use ($producto, $preparadas, $disco, &$escritos) {
                $p = Producto::whereKey($producto->id)->lockForUpdate()->firstOrFail();
                $cantidad = $p->imagenes()->where('es_principal',false)->where('orden','>',0)->count();
                if ($cantidad + count($preparadas) > 8) $this->error('La galeria admite hasta ocho fotografias adicionales.');
                $orden = (int) $p->imagenes()->max('orden');
                if ($orden + count($preparadas) > 32767) $this->error('No hay espacio para otro orden de fotografia.');
                foreach ($preparadas as $foto) {
                    $ruta = 'productos/' . Str::uuid() . '.' . ($foto['ext'] === 'jpeg' ? 'jpg' : $foto['ext']);
                    $escritos[] = $ruta;
                    if (!$disco->put($ruta,$foto['bytes']) || !$disco->exists($ruta)
                        || !hash_equals($foto['sha'],hash('sha256',$disco->get($ruta)))) {
                        throw new \RuntimeException('No se pudo guardar y verificar la fotografia.');
                    }
                    $mini = $this->miniatura($foto['bytes'],$foto['mime']);
                    if ($mini !== null) {
                        $escritos[] = $ruta . '.mini.webp';
                        if (!$disco->put($ruta . '.mini.webp',$mini)) throw new \RuntimeException('No se pudo guardar la miniatura.');
                    }
                    $imagen = $p->imagenes()->create(['ruta'=>'storage/' . $ruta,'es_principal'=>false,'orden'=>++$orden]);
                    DB::table('galeria_binarios')->insert(['imagen_id'=>$imagen->id,'mime'=>$foto['mime'],'sha256'=>$foto['sha'],
                        'contenido'=>$foto['bytes'],'miniatura'=>$mini,'created_at'=>now(),'updated_at'=>now()]);
                }
            });
        } catch (\Throwable $e) {
            // No eliminar archivos si la confirmacion de la BD es incierta; los UUID huerfanos son inocuos.
            foreach ($escritos as $ruta) {
                $base = str_ends_with($ruta,'.mini.webp') ? substr($ruta,0,-10) : $ruta;
                try {
                    if (!DB::table('imagenes_producto')->where('ruta','storage/' . $base)->exists()) $disco->delete($ruta);
                } catch (\Throwable) { /* conservar archivo ante desconexion */ }
            }
            throw $e;
        }
    }

    private function validar(UploadedFile $archivo): array
    {
        $ext = strtolower($archivo->getClientOriginalExtension());
        $mime = $archivo->getMimeType();
        $bytes = $archivo->get();
        if (!isset(self::TIPOS[$ext]) || self::TIPOS[$ext] !== $mime || !is_string($bytes) || strlen($bytes) < 1 || strlen($bytes) > 2 * 1024 * 1024) {
            $this->error('Extensión, MIME o tamaño de fotografía no permitido.');
        }
        $datos = @getimagesizefromstring($bytes);
        if (!$datos || ($datos['mime'] ?? null) !== $mime || $datos[0] < 1 || $datos[1] < 1 || $datos[0] * $datos[1] > 8000000) {
            $this->error('Imagen no válida o superior a ocho megapíxeles.');
        }
        // Decodificar realmente, para no aceptar una cabecera de imagen falsa.
        if (!function_exists('imagecreatefromstring') || !($imagen = @imagecreatefromstring($bytes))) $this->error('GD no está habilitado o la imagen está dañada.');
        imagedestroy($imagen);
        return ['ext'=>$ext,'mime'=>$mime,'bytes'=>$bytes,'sha'=>hash('sha256',$bytes)];
    }

    private function miniatura(string $bytes, string $mime): ?string
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) return null;
        // Mantener JPEG original para respetar su orientacion EXIF sin transformacion.
        if ($mime === 'image/jpeg') return null;
        $datos = @getimagesizefromstring($bytes);
        if (!$datos || max($datos[0],$datos[1]) <= 640) return null;
        $imagen = @imagecreatefromstring($bytes);
        if (!$imagen) return null;
        $escala = 640 / max($datos[0],$datos[1]);
        $w = max(1,(int)round($datos[0]*$escala)); $h = max(1,(int)round($datos[1]*$escala));
        $mini = imagecreatetruecolor($w,$h);
        if (!$mini) { imagedestroy($imagen); return null; }
        imagealphablending($mini,false); imagesavealpha($mini,true);
        imagecopyresampled($mini,$imagen,0,0,0,0,$w,$h,$datos[0],$datos[1]);
        ob_start();
        try { $ok = imagewebp($mini,null,92); $resultado = ob_get_contents(); }
        finally { ob_end_clean(); imagedestroy($imagen); imagedestroy($mini); }
        return $ok && is_string($resultado) && strlen($resultado)>0 ? $resultado : null;
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['fotos'=>$mensaje]);
    }
}
