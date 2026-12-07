<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use Illuminate\Http\Request;

class ConfiguracionController extends Controller
{
    public function actualizarStockMinimo(Request $request)
    {
        $datos = $request->validate([
            'stock_minimo' => 'required|integer|min:3|max:999',
            'tienda_id' => 'nullable|integer|min:0',
            'estado_stock' => 'nullable|in:bajo,agotado',
        ], [
            'stock_minimo.required' => 'Debes ingresar el stock mínimo.',
            'stock_minimo.integer' => 'El stock mínimo debe ser un número entero.',
            'stock_minimo.min' => 'El stock mínimo debe ser de al menos tres unidades.',
            'stock_minimo.max' => 'El stock mínimo no puede superar las 999 unidades.',
        ]);

        Configuracion::establecer('stock_minimo', (string) $datos['stock_minimo'], 'Umbral general de alerta de existencias por variante');

        $filtros = array_filter([
            'tienda_id' => $datos['tienda_id'] ?? null,
            'estado_stock' => $datos['estado_stock'] ?? null,
        ]);

        return redirect()->route('admin.dashboard', $filtros)->with('stock_actualizado', 'Umbral de inventario actualizado correctamente.');
    }
}
