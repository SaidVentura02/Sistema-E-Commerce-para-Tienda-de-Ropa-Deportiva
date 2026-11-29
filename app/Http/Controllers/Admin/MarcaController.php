<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarcaController extends Controller
{
    public function index()
    {
        return view('admin.marcas.index');
    }

    public function listado()
    {
        return response()->json(Marca::orderBy('nombre')->get());
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:marcas,nombre'],
            'activa' => ['required', 'boolean'],
        ]);

        $marca = Marca::create($datos);

        return response()->json($marca, 201);
    }

    public function update(Request $request, Marca $marca)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('marcas', 'nombre')->ignore($marca->id)],
            'activa' => ['required', 'boolean'],
        ]);

        $marca->update($datos);

        return response()->json($marca);
    }

    public function destroy(Marca $marca)
    {
        if ($marca->productos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: la marca tiene productos asociados.',
            ], 409);
        }

        $marca->delete();

        return response()->json(['message' => 'Marca eliminada.']);
    }
}