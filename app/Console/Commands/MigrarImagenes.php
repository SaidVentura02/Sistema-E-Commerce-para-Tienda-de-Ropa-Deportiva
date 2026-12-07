<?php

namespace App\Console\Commands;

use App\Models\Producto;
use App\Services\ImagenProductoService;
use Illuminate\Console\Command;

class MigrarImagenes extends Command
{
    protected $signature = 'imagenes:migrar {--aplicar : Escribe las copias verificadas} {--producto= : ID de un producto para prueba}';
    protected $description = 'Copia las imágenes BLOB al disco público conservando los originales';

    public function handle(ImagenProductoService $imagenes): int
    {
        $consulta = Producto::query()->select('id')->whereNotNull('imagen_blob')->whereNotNull('imagen_mime');
        if ($this->option('producto') !== null) {
            $id = filter_var($this->option('producto'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                $this->error('El ID debe ser un entero positivo.');
                return self::FAILURE;
            }
            $consulta->whereKey($id);
        }
        $this->info('Productos candidatos: ' . (clone $consulta)->count());
        if (!$this->option('aplicar')) {
            $this->comment('Simulación: no se escribieron archivos ni se modificó la base de datos.');
            return self::SUCCESS;
        }
        $migrados = $omitidos = $errores = 0;
        $consulta->chunkById(20, function ($productos) use ($imagenes, &$migrados, &$omitidos, &$errores) {
            foreach ($productos as $producto) {
                try {
                    if ($imagenes->migrar($producto->id)) {
                        $migrados++;
                    } else {
                        $omitidos++;
                    }
                } catch (\Throwable $e) {
                    $errores++;
                    $this->error('Producto ' . $producto->id . ': no se pudo migrar. El BLOB se conserva.');
                    report($e);
                }
            }
        });
        $this->info("Migrados: $migrados | Omitidos: $omitidos | Errores: $errores");
        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
