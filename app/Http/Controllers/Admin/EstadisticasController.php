<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class EstadisticasController extends Controller
{
    public function index()
    {
        return response()->json([
            'top_productos' => $this->topProductos(),
            'ventas_disciplina' => $this->ventasPorDisciplina(),
            'rotacion_tallas' => $this->rotacionTallas(),
        ]);
    }

    private function ventasBase()
    {
        return DB::table('pedidos_detalles as pd')
            ->join('pedidos as ped', 'ped.id', '=', 'pd.pedido_id')
            ->join('facturas as f', 'f.pedido_id', '=', 'ped.id')
            ->join('variantes_productos as v', 'v.id', '=', 'pd.variante_id')
            ->join('productos as p', 'p.id', '=', 'v.producto_id')
            ->where('f.estado', 'EMITIDA')
            ->where('ped.estado', '!=', 'CANCELADO');
    }

    private function topProductos()
    {
        return $this->ventasBase()
            ->groupBy('p.id', 'p.nombre')
            ->selectRaw('p.nombre as etiqueta, SUM(pd.cantidad) as valor')
            ->orderByDesc('valor')
            ->orderBy('p.nombre')
            ->limit(5)
            ->get();
    }

    private function ventasPorDisciplina()
    {
        return $this->ventasBase()
            ->join('disciplinas as d', 'd.id', '=', 'p.disciplina_id')
            ->groupBy('d.id', 'd.nombre')
            ->selectRaw('d.nombre as etiqueta, ROUND(SUM(pd.cantidad * pd.precio_unitario), 2) as valor')
            ->orderByDesc('valor')
            ->get();
    }

    private function rotacionTallas()
    {
        return $this->ventasBase()
            ->join('tallas as t', 't.id', '=', 'v.talla_id')
            ->groupBy('t.id', 't.nombre', 't.tipo')
            ->selectRaw('t.nombre as etiqueta, t.tipo as tipo, SUM(pd.cantidad) as valor')
            ->orderByDesc('valor')
            ->orderBy('t.nombre')
            ->limit(10)
            ->get();
    }
}
