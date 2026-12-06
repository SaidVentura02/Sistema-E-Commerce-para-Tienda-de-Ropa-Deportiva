<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:50',
                'unique:colores,nombre'
            ],
            'codigo_hex' => [
                'nullable',
                'regex:/^#[0-9A-Fa-f]{6}$/'
            ],
        ]);
        return response()->json(Color::create($datos), 201);
    }

    public function update(Request $request, Color $color)
    {
        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:50',
                Rule::unique('colores', 'nombre')
                    ->ignore($color->id)
            ],
            'codigo_hex' => [
                'nullable',
                'regex:/^#[0-9A-Fa-f]{6}$/'
            ],
        ]);
        $color->update($datos);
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
