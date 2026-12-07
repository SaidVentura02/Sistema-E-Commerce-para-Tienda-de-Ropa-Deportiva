<?php

namespace App\Console\Commands;

use App\Services\ApartadoService;
use Illuminate\Console\Command;

class ExpirarApartados extends Command
{
    protected $signature = 'apartados:expirar';
    protected $description = 'Marca como expirados los apartados vencidos sin alterar stock fisico';

    public function handle(ApartadoService $servicio): int
    {
        $this->info('Apartados expirados: ' . $servicio->expirar());
        return self::SUCCESS;
    }
}
