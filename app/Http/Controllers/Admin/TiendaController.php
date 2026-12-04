<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tienda;
use App\Models\Departamento;
use App\Models\Municipio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function store(Request $request)
    {
        $datos = $this->validarDatos($request);
        unset($datos['departamento_id']);
        $datos['activa'] = true;

        $tienda = Tienda::create($datos);

        $tienda->load('municipio.departamento');
        $tienda->loadCount('productos');

        return response()->json($tienda, 201);
    }

    public function update(Request $request, Tienda $tienda)
    {
        $datos = $this->validarDatos($request, $tienda);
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

    private function validarDatos(
        Request $request,
        ?Tienda $tienda = null
    ): array {
        $nombreUnico = Rule::unique('tiendas', 'nombre');
        $rtnUnico = Rule::unique('tiendas', 'rtn');
        if ($tienda) {
            $nombreUnico->ignore($tienda->id);
            $rtnUnico->ignore($tienda->id);
        }
        return $request->validate([
            'departamento_id' => [
                'required',
                'exists:departamentos,id',
            ],
            'municipio_id' => [
                'required',
                Rule::exists('municipios', 'id')
                    ->where(
                        'departamento_id',
                        $request->input('departamento_id')
                    ),
            ],
            'nombre' => [
                'required',
                'string',
                'max:100',
                $nombreUnico,
            ],
            'razon_social' => [
                'nullable',
                'string',
                'max:150',
            ],
            'rtn' => [
                'required',
                'regex:/^[0-9]{14}$/',
                $rtnUnico,
            ],
            'codigo_establecimiento' => [
                'required',
                'regex:/^[0-9]{3}$/',
            ],
            'direccion' => [
                'required',
                'string',
                'max:1000',
            ],
            'telefono' => [
                'nullable',
                'string',
                'max:20',
            ],
            'correo' => [
                'nullable',
                'email',
                'max:150',
            ],
        ]);
    }
}
