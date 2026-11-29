<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function show($id)
    {
        $producto = Producto::with([
            'marca',
            'categoria',
            'disciplina',
            'imagenes',
            'imagenPrincipal',
            'variantes.talla',
            'variantes.color',
        ])
        ->where('activo', true)
        ->findOrFail($id);

        $variantes = $producto->variantes
            ->where('activo', true);

        $tallas = $variantes
            ->pluck('talla')
            ->unique('id')
            ->sortBy('orden');

        $colores = $variantes
            ->pluck('color')
            ->unique('id');

        return view('tienda.producto', compact('producto','tallas','colores'));
    }
}
