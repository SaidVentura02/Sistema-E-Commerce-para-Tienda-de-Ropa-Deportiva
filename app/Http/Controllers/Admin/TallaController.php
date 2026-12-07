<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TallaRequest;
use App\Models\Talla;

class TallaController extends Controller
{
    public function index()
    {
        return view('admin.tallas.index');
    }

    public function listado()
    {
        return response()->json(
            Talla::orderBy('tipo')
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get()
        );
    }

    public function store(TallaRequest $request)
    {
        return response()->json(Talla::create($request->validated()), 201);
    }

    public function update(TallaRequest $request, Talla $talla)
    {
        $talla->update($request->validated());

        return response()->json($talla);
    }

    public function destroy(Talla $talla)
    {
        if ($talla->variantes()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: la talla tiene variantes de productos asociadas.',
            ], 409);
        }
        $talla->delete();
        return response()->json([
            'message' => 'Talla eliminada.'
        ]);
    }
}