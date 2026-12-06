<?php

namespace App\Services;

use App\Models\Tienda;
use Illuminate\Support\Collection;

class SucursalService
{
    private ?Collection $tiendas = null;

    //obtener sucursales activas
    public function disponibles(): Collection
    {
        return $this->tiendas ??= Tienda::where('activa', true)->orderBy('id')->get(['id', 'nombre']);
    }

    //obtener sucursal seleccionada
    public function actual(): Tienda
    {
        $tiendas = $this->disponibles();
        $tienda = $tiendas->firstWhere('id', (int) session('tienda_id', 1)) ?? $tiendas->first();

        abort_unless($tienda, 503, 'No hay sucursales disponibles.');

        session(['tienda_id' => $tienda->id]);

        return $tienda;
    }

    public function id(): int
    {
        return (int) $this->actual()->id;
    }
}