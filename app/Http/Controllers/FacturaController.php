<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use Illuminate\Http\Request;

class FacturaController extends Controller
{
    public function show($id = null)
    {
        $factura = $id
            ? Factura::with(['caiRango.tienda', 'detalles'])->findOrFail($id)
            : Factura::with(['caiRango.tienda', 'detalles'])->firstOrFail();

        $listaFacturas = Factura::with('caiRango.tienda')->orderBy('id')->get();

        return view('tienda.factura_sar', compact('factura', 'listaFacturas'));
    }
}