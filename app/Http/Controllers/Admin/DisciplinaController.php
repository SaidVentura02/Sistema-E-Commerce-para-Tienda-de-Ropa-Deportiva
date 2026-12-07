<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DisciplinaRequest;
use App\Models\Disciplina;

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

    public function store(DisciplinaRequest $request)
    {
        return response()->json(Disciplina::create($request->validated()), 201);
    }

    public function update(DisciplinaRequest $request, Disciplina $disciplina)
    {
        $disciplina->update($request->validated());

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