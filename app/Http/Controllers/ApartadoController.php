<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApartadoRequest;
use App\Models\Apartado;
use App\Services\ApartadoService;
use App\Services\SucursalService;
use Illuminate\Http\Request;

class ApartadoController extends Controller
{
    public function index(Request $request, ApartadoService $servicio)
    {
        $apartados = Apartado::query()->where('user_id', $request->user()->id)->whereNotNull('tienda_id')
            ->with(['variante.producto:id,nombre', 'variante.talla:id,nombre', 'variante.color:id,nombre', 'tienda:id,nombre'])
            ->latest('id')->paginate(15);
        return view('tienda.apartados', compact('apartados'));
    }

    public function store(ApartadoRequest $request, ApartadoService $servicio, SucursalService $sucursales)
    {
        $data = $request->validated();
        $servicio->reservar($request->user()->id, $sucursales->id(), $data['variante_id'], $data['cantidad']);
        if ($request->expectsJson()) return response()->json(['ok' => true, 'url' => route('apartados.index')], 201);
        return redirect()->route('apartados.index')->with('success', 'Reserva realizada por 48 horas.');
    }

    public function desdeCarrito(Request $request, int $variante, ApartadoService $servicio, SucursalService $sucursales)
    {
        $servicio->reservar($request->user()->id, $sucursales->id(), $variante, 1, true);
        return redirect()->route('apartados.index')->with('success', 'Articulo trasladado a apartados por 48 horas.');
    }

    public function cancelar(Request $request, int $apartado, ApartadoService $servicio)
    {
        $servicio->cancelar($request->user()->id, $apartado);
        return back()->with('success', 'Reserva liberada.');
    }

    public function comprar(Request $request, int $apartado, ApartadoService $servicio, SucursalService $sucursales)
    {
        $servicio->pasarAlCarrito($request->user()->id, $apartado, $sucursales->id());
        return redirect()->route('carrito.index')->with('success', 'Reserva agregada al carrito. Se mantiene hasta su vencimiento o compra.');
    }
}
