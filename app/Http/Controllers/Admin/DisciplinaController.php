<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Disciplina;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DisciplinaController extends Controller
{
    public function index()
    {
        return view('admin.disciplinas.index');
    }

    public function listado()
    {
        return response()->json(Disciplina::orderBy('nombre')->get());
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:disciplinas,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(Disciplina::create($datos), 201);
    }

    public function update(Request $request, Disciplina $disciplina)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('disciplinas', 'nombre')->ignore($disciplina->id)],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $disciplina->update($datos);

        return response()->json($disciplina);
    }

    public function destroy(Disciplina $disciplina)
    {
        if ($disciplina->productos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: la disciplina tiene productos asociados.',
            ], 409);
        }

        $disciplina->delete();

        return response()->json(['message' => 'Disciplina eliminada.']);
    }
}