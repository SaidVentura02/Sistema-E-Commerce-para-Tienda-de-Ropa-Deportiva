<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarcaRequest;
use App\Models\Marca;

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

    public function store(MarcaRequest $request)
    {
        $marca = Marca::create($request->validated());

        return response()->json($marca, 201);
    }

    public function update(MarcaRequest $request, Marca $marca)
    {
        $marca->update($request->validated());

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