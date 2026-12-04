<?php

namespace App\Http\Controllers;

use App\Models\Disciplina;
use App\Models\Producto;

class HomeController extends Controller
{
    public function index()
    {
        $disciplinas = Disciplina::orderBy('id')->take(4)->get();

        $columnas = [
            'id', 'marca_id', 'categoria_id', 'disciplina_id',
            'nombre', 'imagen_mime', 'modelo_3d',
            'precio', 'precio_oferta', 'destacado', 'activo',
        ];

        $novedades = Producto::select($columnas)
            ->with(['marca', 'categoria', 'imagenPrincipal'])
            ->where('activo', true)
            ->orderByDesc('destacado')
            ->latest('id')
            ->take(8)
            ->get();

        $ofertas = Producto::select($columnas)
            ->with(['marca', 'categoria', 'imagenPrincipal'])
            ->where('activo', true)
            ->whereNotNull('precio_oferta')
            ->latest('id')
            ->take(4)
            ->get();

        return view('tienda.home', compact('disciplinas', 'novedades', 'ofertas'));
    }
}