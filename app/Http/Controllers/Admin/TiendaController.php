<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TiendaRequest;
use App\Models\Tienda;
use App\Models\Departamento;
use App\Models\Municipio;
use Illuminate\Http\Request;

class TiendaController extends Controller
{
    public function index()
    {
        return view('admin.tiendas.index');
    }

    public function listado()
    {
        $tiendas = Tienda::with('municipio.departamento')
            ->withCount('productos')
            ->orderBy('nombre')
            ->get();

        return response()->json($tiendas);
    }

    public function show(Tienda $tienda)
    {
        $tienda->load('municipio.departamento');
        $tienda->loadCount('productos');

        return response()->json($tienda);
    }

    public function store(TiendaRequest $request)
    {
        $datos = $request->validated();
        unset($datos['departamento_id']);
        $datos['activa'] = true;

        $tienda = Tienda::create($datos);

        $tienda->load('municipio.departamento');
        $tienda->loadCount('productos');

        return response()->json($tienda, 201);
    }

    public function update(TiendaRequest $request, Tienda $tienda)
    {
        $datos = $request->validated();
        unset($datos['departamento_id']);
        $tienda->update($datos);

        $tienda->load('municipio.departamento');
        $tienda->loadCount('productos');

        return response()->json($tienda);
    }

    public function cambiarEstado(Request $request, Tienda $tienda)
    {
        $datos = $request->validate([
            'activa' => ['required', 'boolean'],
        ]);

        $tienda->update([
            'activa' => $datos['activa'],
        ]);

        return response()->json([
            'message' => $tienda->activa
                ? 'Sucursal activada correctamente.'
                : 'Sucursal desactivada correctamente.',
            'tienda' => $tienda,
        ]);
    }

    public function departamentos()
    {
        return response()->json(
            Departamento::orderBy('nombre')
                ->get(['id', 'codigo', 'nombre'])
        );
    }

    public function municipios(Departamento $departamento)
    {
        return response()->json(
            $departamento->municipios()
                ->orderBy('nombre')
                ->get([
                    'id',
                    'departamento_id',
                    'codigo',
                    'nombre'
                ])
        );
    }

    public function productos(Tienda $tienda)
    {
        return response()->json(
            $tienda->productos()
                ->orderBy('nombre')
                ->get([
                    'id',
                    'tienda_id',
                    'nombre',
                    'precio',
                    'activo'
                ])
        );
    }
}