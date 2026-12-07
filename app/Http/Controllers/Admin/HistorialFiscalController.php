<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HistorialFiscalRequest;
use App\Models\Factura;
use App\Models\Tienda;

class HistorialFiscalController extends Controller
{
    public function index(HistorialFiscalRequest $request)
    {
        $filtros = $request->validated();
        $consulta = Factura::query()->with('caiRango.tienda');
        if (!empty($filtros['desde'])) $consulta->whereDate('fecha_emision', '>=', $filtros['desde']);
        if (!empty($filtros['hasta'])) $consulta->whereDate('fecha_emision', '<=', $filtros['hasta']);
        if (!empty($filtros['estado'])) $consulta->where('estado', $filtros['estado']);
        if (!empty($filtros['tienda_id'])) $consulta->whereHas('caiRango', fn ($q) => $q->where('tienda_id', $filtros['tienda_id']));
        if (!empty($filtros['correlativo'])) {
            $numero = str_replace('-', '', $filtros['correlativo']);
            if (strlen($numero) === 16) {
                $consulta->where('correlativo', (int) substr($numero, 8))
                    ->whereHas('caiRango', fn ($q) => $q->where('punto_emision', substr($numero,3,3))->where('tipo_documento',substr($numero,6,2))
                        ->whereHas('tienda', fn ($t) => $t->where('codigo_establecimiento',substr($numero,0,3))));
            } else $consulta->where('correlativo', (int) $numero);
        }
        $resumen = (clone $consulta)->where('estado','EMITIDA')->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(subtotal - descuentos),0) as base, COALESCE(SUM(isv),0) as isv, COALESCE(SUM(total),0) as total')->first();
        $facturas = $consulta->orderByDesc('fecha_emision')->orderByDesc('id')->paginate(20)->withQueryString();
        $tiendas = Tienda::orderBy('nombre')->get(['id','nombre']);
        return view('admin.historial-fiscal', compact('facturas','tiendas','filtros','resumen'));
    }
}
