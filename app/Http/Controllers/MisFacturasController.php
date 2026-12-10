<?php

namespace App\Http\Controllers;

use App\Http\Requests\MisFacturasRequest;
use App\Services\HistorialFacturasClienteService;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class MisFacturasController extends Controller
{
    public function index(MisFacturasRequest $request, HistorialFacturasClienteService $historial): Response
    {
        $usuarioId = (int) $request->user()->getAuthIdentifier();
        $filtros = $request->validated();
        $consulta = $historial->consulta($usuarioId, $filtros);
        $resumen = $historial->consultaResumen($consulta)->first();
        $tiendas = $historial->consultaTiendas($usuarioId)->get();

        $facturas = $consulta->select(['id', 'pedido_id', 'cai_rango_id', 'correlativo', 'fecha_emision', 'estado', 'total'])
            ->with(['pedido:id,numero_pedido', 'caiRango:id,tienda_id,punto_emision,tipo_documento', 'caiRango.tienda:id,nombre,codigo_establecimiento'])
            ->orderByDesc('fecha_emision')->orderByDesc('id')->paginate(15)
            ->appends(Arr::except($filtros, ['page']));

        return response()->view('tienda.mis-facturas', compact('facturas', 'resumen', 'tiendas', 'filtros'))
            ->header('Cache-Control', 'private, no-store');
    }
}
