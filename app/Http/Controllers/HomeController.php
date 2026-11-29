<?php

namespace App\Http\Controllers;

use App\Models\Disciplina;
use App\Models\Producto;

class HomeController extends Controller
{
    public function index()
    {
        $disciplinas = Disciplina::orderBy('id')->take(4)->get();

        $novedades = Producto::with('imagenPrincipal')
            ->where('activo', true)
            ->latest('id')
            ->take(8)
            ->get();

        $ofertas = Producto::with('imagenPrincipal')
            ->where('activo', true)
            ->whereNotNull('precio_oferta')
            ->take(4)
            ->get();

        return view('home', compact('disciplinas', 'novedades', 'ofertas'));
    }
}