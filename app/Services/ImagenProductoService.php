<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ImagenProductoService
{
    private const TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    // Solo se reconocen como nuevas las rutas UUID creadas por este servicio.
    public static function rutaControlada(?string $ruta): bool
    {
        return $ruta !== null && preg_match('~^storage/productos/[a-f0-9-]{36}\.(jpg|png|webp)$~D', $ruta) === 1;
    }

    public static function urlArchivo(?string $ruta, bool $miniatura = false): ?string
    {
        if (!self::rutaControlada($ruta) || !is_file(public_path($ruta))) {
            return null;
        }
        return self::urlConMiniatura($ruta, $miniatura);
    }

    // Solo se utiliza con rutas de imagen conocidas por el modelo.
    public static function urlConMiniatura(string $ruta, bool $miniatura = false): string
    {
        if ($miniatura && is_file(public_path($ruta . '.mini.webp'))) {
            return asset($ruta . '.mini.webp');
        }
        return asset($ruta);
    }

    public function guardar(Producto $producto, UploadedFile $archivo): string
    {
        $bytes = $archivo->get();
        $mime = $archivo->getMimeType();
        if (!is_string($bytes) || !isset(self::TIPOS[$mime])) {
            throw ValidationException::withMessages(['imagen' => 'La imagen no es válida.']);
        }
        return $this->persistir($producto->id, $bytes, $mime, false);
    }

    // Conserva el BLOB y su MIME: la foto anterior sigue disponible como respaldo.
    public function migrar(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $producto = Producto::select('id', 'imagen_mime', 'imagen_blob')->lockForUpdate()->findOrFail($id);
            $actual = $producto->imagenPrincipal()->first();
            if (self::urlArchivo($actual?->ruta) !== null || empty($producto->imagen_blob) || empty($producto->imagen_mime)) {
                return false;
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($producto->imagen_blob);
            if (!isset(self::TIPOS[$mime])) {
                throw new RuntimeException('Tipo de imagen histórica no compatible con la lista blanca. Se conserva el BLOB.');
            }
            $this->guardarConBloqueo($producto, $producto->imagen_blob, $mime, true);
            return true;
        });
    }

    private function persistir(int $id, string $bytes, string $mime, bool $migracion): string
    {
        return DB::transaction(function () use ($id, $bytes, $mime, $migracion) {
            $producto = Producto::select('id', 'imagen_mime')->lockForUpdate()->findOrFail($id);
            return $this->guardarConBloqueo($producto, $bytes, $mime, $migracion);
        });
    }

    private function guardarConBloqueo(Producto $producto, string $bytes, string $mime, bool $migracion): string
    {
        // UUID, extensión determinada por el servidor y directorio fijo, nunca por el nombre enviado.
        $ruta = 'productos/' . Str::uuid() . '.' . self::TIPOS[$mime];
        $disk = Storage::disk('public');
        $rutaPublica = 'storage/' . $ruta;
        try {
            if (!$disk->put($ruta, $bytes) || !$disk->exists($ruta)) {
                throw new RuntimeException('No se pudo escribir la imagen en el disco público.');
            }
            if (!is_file(public_path($rutaPublica)) || hash_file('sha256', public_path($rutaPublica)) !== hash('sha256', $bytes)) {
                throw new RuntimeException('El almacenamiento público no está accesible o la copia no coincide. Compruebe storage:link.');
            }
            // La miniatura es opcional; la fotografía original siempre permanece intacta.
            try {
                $this->crearMiniatura($ruta, $bytes);
            } catch (\Throwable $e) {
                $disk->delete($ruta . '.mini.webp');
                report($e);
            }
            $producto->imagenes()->where('es_principal', true)->update(['es_principal' => false]);
            $producto->imagenes()->create(['ruta' => $rutaPublica, 'es_principal' => true, 'orden' => 0]);
            if (!$migracion) {
                // Mantener la fotografia actual disponible
                // en todos los entornos que comparten TiDB.
                $producto->update([
                    'imagen_blob' => $bytes,
                    'imagen_mime' => $mime,
                ]);
            }
            return asset($rutaPublica);
        } catch (\Throwable $e) {
            $disk->delete([$ruta, $ruta . '.mini.webp']);
            throw $e;
        }
    }

    private function crearMiniatura(string $ruta, string $bytes): void
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
            return;
        }
        $datos = @getimagesizefromstring($bytes);
        if (!$datos || $datos[0] < 1 || $datos[1] < 1 || $datos[0] * $datos[1] > 8000000 || max($datos[0], $datos[1]) <= 640) {
            return;
        }
        // GD no interpreta automáticamente la orientación EXIF de las fotos JPEG.
        if ($datos['mime'] === 'image/jpeg') {
            if (!function_exists('exif_read_data')) return;
            $exif = @exif_read_data(public_path('storage/' . $ruta));
            if ((int) ($exif['Orientation'] ?? 1) !== 1) return;
        }
        $original = @imagecreatefromstring($bytes);
        if (!$original) return;
        $escala = min(1, 640 / max($datos[0], $datos[1]));
        $ancho = max(1, (int) round($datos[0] * $escala));
        $alto = max(1, (int) round($datos[1] * $escala));
        $mini = imagecreatetruecolor($ancho, $alto);
        if (!$mini) return;
        imagealphablending($mini, false);
        imagesavealpha($mini, true);
        imagecopyresampled($mini, $original, 0, 0, 0, 0, $ancho, $alto, $datos[0], $datos[1]);
        $destino = public_path('storage/' . $ruta . '.mini.webp');
        if (!@imagewebp($mini, $destino, 92) || !is_file($destino) || filesize($destino) === 0) {
            @unlink($destino);
        }
    }
}
