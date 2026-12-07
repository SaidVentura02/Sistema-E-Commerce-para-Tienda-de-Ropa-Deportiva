<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransferenciaBancaria;
use Illuminate\Http\Request;

class TesoreriaController extends Controller
{
    public function referencias(Request $request)
    {
        $datos = $request->validate([
            'estado' => 'nullable|in:DISPONIBLE,CONSUMIDA,ANULADA',
            'buscar' => 'nullable|string|max:100'
        ]);

        $referencias = TransferenciaBancaria::where('naturaleza', TransferenciaBancaria::INGRESO)
            ->when(!empty($datos['estado']), fn($q) => $q->where('estado', $datos['estado']))
            ->when(!empty($datos['buscar']), fn($q) => $q->where('referencia', 'like', '%' . $datos['buscar'] . '%'))
            ->orderBy('estado')->orderBy('monto')->paginate(20)->withQueryString();

        return view('admin.tesoreria.referencias', compact('referencias'));
    }
}