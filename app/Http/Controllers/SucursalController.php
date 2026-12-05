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
            'tienda_id' => 'required|integer|exists:tiendas,id'
        ]);

        $tienda = Tienda::whereKey($request->tienda_id)->where('activa', true)->first();

        if (!$tienda) {
            return back()->withErrors(['tienda_id' => 'La sucursal seleccionada no está disponible.']);
        }

        session(['tienda_id' => $tienda->id]);
        session()->forget(['carrito', 'carritos_sucursales']);

        $anterior = url()->previous();
        $ruta = parse_url($anterior, PHP_URL_PATH);
        $consulta = [];

        if ($ruta === '/catalogo') {
            parse_str(parse_url($anterior, PHP_URL_QUERY) ?? '', $consulta);
            unset($consulta['page']);

            return redirect()->route('catalogo.index', $consulta);
        }

        if (in_array($ruta, ['/carrito', '/checkout'], true) && auth()->check() && auth()->user()->role?->nombre === 'Cliente') {
            return redirect()->route('carrito.index');
        }

        if (str_starts_with($ruta ?? '', '/productos/')) {
            return redirect()->route('catalogo.index');
        }

        return redirect()->route('inicio');
    }
}