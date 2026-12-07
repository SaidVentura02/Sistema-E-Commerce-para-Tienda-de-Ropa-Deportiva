<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Services\SucursalService;
use Illuminate\Database\Eloquent\Collection;

class HomeController extends Controller
{
    public function index(SucursalService $sucursales)
    {
        $tienda_id = $sucursales->id();

        $columnas = [
            'id',
            'marca_id',
            'categoria_id',
            'disciplina_id',
            'nombre',
            'imagen_mime',
            'modelo_3d',
            'precio',
            'precio_oferta',
            'destacado',
            'activo',
        ];

        $novedades = Producto::select($columnas)
            ->disponibleEnSucursal($tienda_id)
            ->orderByDesc('destacado')
            ->latest('id')
            ->take(8)
            ->get();

        $ofertas = Producto::select($columnas)
            ->disponibleEnSucursal($tienda_id)
            ->whereNotNull('precio_oferta')
            ->latest('id')
            ->take(4)
            ->get();

        // Cargar las relaciones de ambos grupos conjuntamente.
        $temporada = Producto::select($columnas)
            ->disponibleEnSucursal($tienda_id)->where('temporada', true)
            ->orderByDesc('destacado')->latest('id')->take(4)->get();

        $productos = new Collection(
            array_merge(
                $novedades->all(),
                $ofertas->all(), $temporada->all()
            )
        );

        $productos->load([
            'marca',
            'categoria',
            'imagenPrincipal',
        ]);
        
        return view('tienda.home', compact(
            'novedades',
            'ofertas', 'temporada'));
    }
}
