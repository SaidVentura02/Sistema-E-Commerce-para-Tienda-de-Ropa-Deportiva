<?php

namespace App\Console\Commands;

use App\Models\Producto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RegistrarFotoGaleria extends Command
{
    protected $signature = 'galeria:registrar {producto : ID del producto} {ruta : Ruta relativa a public} {--aplicar : Registrar la foto en la base de datos}';

    protected $description = 'Valida y registra una foto secundaria que ya existe en el repositorio; sin --aplicar solo simula.';

    public function handle(): int
    {
        $id = filter_var($this->argument('producto'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ruta = (string) $this->argument('ruta');
        $tipos = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

        // Se aceptan solamente fotos nuevas con UUID en la carpeta pública controlada.
        if (!$id || !preg_match('~^img/productos/galeria-[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}\.(jpg|jpeg|png|webp)$~D', $ruta, $partes)) {
            $this->error('Indica un ID positivo y una ruta img/productos/galeria-UUID.jpg, jpeg, png o webp.');
            return self::FAILURE;
        }

        $directorio = realpath(public_path('img/productos'));
        $archivo = realpath(public_path($ruta));
        if (!$directorio || !$archivo || !is_file($archivo) || dirname($archivo) !== $directorio) {
            $this->error('No existe una fotografía válida en la carpeta indicada.');
            return self::FAILURE;
        }

        $tamano = filesize($archivo);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($archivo);
        $datos = @getimagesize($archivo);
        if ($tamano === false || $tamano < 1 || $tamano > 4 * 1024 * 1024
            || $mime !== $tipos[$partes[1]] || !$datos || ($datos['mime'] ?? null) !== $mime) {
            $this->error('La imagen debe ser válida, coincidir con su extensión y no superar 4 MiB.');
            return self::FAILURE;
        }

        $producto = Producto::select('id', 'nombre')->find($id);
        if (!$producto) {
            $this->error('El producto no existe.');
            return self::FAILURE;
        }

        $this->info('Producto: ' . $producto->nombre . ' | Ruta: ' . $ruta);
        if ($producto->imagenes()->where('ruta', $ruta)->exists()) {
            $this->warn('Esta fotografía ya está registrada para el producto; no se modificó nada.');
            return self::SUCCESS;
        }
        if (!$this->option('aplicar')) {
            $this->info('Simulación: no se escribieron archivos ni se modificó la base de datos.');
            return self::SUCCESS;
        }

        $this->warn('La ruta debe existir también en todos los equipos y en producción antes de modificar una base compartida.');
        if (!$this->confirm('¿Confirmas que usas una base de pruebas o que el archivo ya está publicado y respaldado?')) {
            $this->info('Operación cancelada.');
            return self::SUCCESS;
        }

        $creada = DB::transaction(function () use ($id, $ruta) {
            $producto = Producto::select('id')->lockForUpdate()->findOrFail($id);
            if ($producto->imagenes()->where('ruta', $ruta)->exists()) {
                return false;
            }
            $orden = max(0, (int) $producto->imagenes()->max('orden')) + 1;
            $producto->imagenes()->create([
                'ruta' => $ruta,
                'es_principal' => false,
                'orden' => $orden,
            ]);
            return true;
        });

        $this->info($creada ? 'Fotografía secundaria registrada.' : 'La foto ya estaba registrada.');
        return self::SUCCESS;
    }
}
