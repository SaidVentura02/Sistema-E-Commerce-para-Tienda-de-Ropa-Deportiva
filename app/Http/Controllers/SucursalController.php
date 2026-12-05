<?php

namespace App\Http\Controllers;

use App\Models\Tienda;
use App\Services\SucursalService;
use Illuminate\Http\Request;

class SucursalController extends Controller
{
     public function seleccionar(Request $request, SucursalService $sucursales)
    {
        $request->validate([
            'tienda_id' => 'required|integer|exists:tiendas,id',
        ]);

        $tienda = Tienda::whereKey($request->tienda_id)->where('activa', true)->first();

        if (!$tienda) {
            return back()->withErrors(['tienda_id' => 'La sucursal seleccionada no está disponible.']);
        }

        $actual = $sucursales->id();

        if ($actual !== (int) $tienda->id) {
            $carritos = session('carritos_sucursales', []);
            $carritos[$actual] = session('carrito', []);

            session([
                'tienda_id' => $tienda->id,
                'carritos_sucursales' => $carritos,
                'carrito' => $carritos[$tienda->id] ?? [],
            ]);
        }

        return redirect()->route('inicio');
    }
}
