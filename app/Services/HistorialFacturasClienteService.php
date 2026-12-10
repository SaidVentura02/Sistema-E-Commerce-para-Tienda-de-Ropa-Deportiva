<?php

namespace App\Services;

use App\Models\CaiRango;
use App\Models\Factura;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Builder;

class HistorialFacturasClienteService
{
    public function consulta(int $usuarioId, array $filtros): Builder
    {
        // El ID proviene de la sesión autenticada, nunca de los filtros.
        $consulta = Factura::query()->visiblesParaCliente($usuarioId);

        if (!empty($filtros['desde'])) {
            $consulta->whereDate('fecha_emision', '>=', $filtros['desde']);
        }
        if (!empty($filtros['hasta'])) {
            $consulta->whereDate('fecha_emision', '<=', $filtros['hasta']);
        }
        if (!empty($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }
        if (!empty($filtros['tienda_id'])) {
            $consulta->whereHas('caiRango', fn (Builder $rango) => $rango->where('tienda_id', $filtros['tienda_id']));
        }
        if (isset($filtros['correlativo']) && $filtros['correlativo'] !== '') {
            $numero = str_replace('-', '', $filtros['correlativo']);
            if (strlen($numero) === 16) {
                $consulta->where('correlativo', (int) substr($numero, 8))
                    ->whereHas('caiRango', function (Builder $rango) use ($numero) {
                        $rango->where('punto_emision', substr($numero, 3, 3))
                            ->where('tipo_documento', substr($numero, 6, 2))
                            ->whereHas('tienda', fn (Builder $tienda) => $tienda->where('codigo_establecimiento', substr($numero, 0, 3)));
                    });
            } else {
                $consulta->where('correlativo', (int) $numero);
            }
        }

        return $consulta;
    }

    public function consultaResumen(Builder $consulta): Builder
    {
        // Los comprobantes anulados se conservan en el historial, pero no suman al total facturado vigente.
        return (clone $consulta)->where('estado', 'EMITIDA')
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total');
    }

    public function consultaTiendas(int $usuarioId): Builder
    {
        $rangos = Factura::query()->visiblesParaCliente($usuarioId)->select('cai_rango_id');

        return Tienda::query()->whereIn('id', CaiRango::query()->whereIn('id', $rangos)->select('tienda_id'))
            ->orderBy('nombre')->orderBy('id')->select('id', 'nombre');
    }
}
