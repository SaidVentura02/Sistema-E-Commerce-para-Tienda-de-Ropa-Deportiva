<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use Illuminate\Http\Request;

class FacturaController extends Controller
{
    public function show(Request $request, $id = null)
    {
        $consulta = Factura::with(['caiRango.tienda', 'detalles']);

        if ($request->user()->role?->nombre === 'Cliente') {
            $consulta->whereHas('pedido', fn($q) => $q->where('user_id', $request->user()->id));
        }

        $factura = $id ? (clone $consulta)->findOrFail($id) : (clone $consulta)->latest('id')->firstOrFail();
        $listaFacturas = collect([$factura]);

        return view('tienda.factura_sar', compact('factura', 'listaFacturas'));
    }
}