<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ColorRequest;
use App\Models\Color;

class ColorController extends Controller
{
    public function index()
    {
        return view('admin.colores.index');
    }

    public function listado()
    {
        return response()->json(Color::orderBy('nombre')->get());
    }

    public function store(ColorRequest $request)
    {
        return response()->json(Color::create($request->validated()), 201);
    }

    public function update(ColorRequest $request, Color $color)
    {
        $color->update($request->validated());

        return response()->json($color);
    }

    public function destroy(Color $color)
    {
        if ($color->variantes()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el color tiene variantes de productos asociadas',
            ], 409);
        }
        $color->delete();
        return response()->json([
            'message' => 'Color eliminado.'
        ]);
    }
}