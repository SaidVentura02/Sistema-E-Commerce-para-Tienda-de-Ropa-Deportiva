<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function dashboardData(){
        $totalVentas = DB::table('facturas')->sum('total');
        $totalPedidos = DB::table('pedidos')->count();
        $promedioIngresos = DB::table('facturas')->avg('total');
        $pedidosEntregado = DB::table('pedidos')->where(['estado' => 'ENTREGADO'])->count();

        $listaPedidos = DB::table('pedidos')->get();
        $listaDesabasto = DB::table('variantes_productos')
                                ->join('productos', 'producto_id', '=', 'productos.id')
                                ->join('tallas', 'talla_id', '=', 'tallas.id')
                                ->join('colores', 'color_id', '=', 'colores.id')
                                ->where('stock', '<=', 3)
                                ->select('productos.nombre as pNombre','tallas.nombre as tNombre','colores.nombre as cNombre','variantes_productos.stock')->get();

        return view('admin.dashboard', compact('totalVentas', 'totalPedidos', 'promedioIngresos', 'pedidosEntregado', 'listaPedidos', 'listaDesabasto'));
    }
}