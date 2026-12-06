<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Talla;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:30',
                Rule::unique('tallas', 'nombre')
                    ->where('tipo', $request->input('tipo'))
            ],
            'tipo' => ['required', Rule::in(['Ropa', 'Calzado', 'Accesorios'])],
            'orden' => ['required', 'integer', 'min:0', 'max:32767'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        return response()->json(Talla::create($datos), 201);
    }

    public function update(Request $request, Talla $talla)
    {
        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:30',
                Rule::unique('tallas', 'nombre')
                    ->where('tipo', $request->input('tipo'))
                    ->ignore($talla->id)
            ],
            'tipo' => ['required', Rule::in(['Ropa', 'Calzado', 'Accesorios'])],
            'orden' => ['required', 'integer', 'min:0', 'max:32767'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $talla->update($datos);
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
