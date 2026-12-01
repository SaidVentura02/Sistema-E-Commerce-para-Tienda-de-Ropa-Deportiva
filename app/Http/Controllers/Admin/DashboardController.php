<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $inicioMesAnterior = Carbon::now()->subMonth()->startOfMonth();
        $finMesAnterior = Carbon::now()->subMonth()->endOfMonth();

        // 1. KPIs del mes actual vs mes anterior
        $ventasMes = (float) DB::table('facturas')
            ->where('estado', 'EMITIDA')
            ->where('fecha_emision', '>=', $inicioMes)
            ->sum('total');

        $ventasMesAnterior = (float) DB::table('facturas')
            ->where('estado', 'EMITIDA')
            ->whereBetween('fecha_emision', [$inicioMesAnterior, $finMesAnterior])
            ->sum('total');

        $variacionVentas = $ventasMesAnterior > 0
            ? round((($ventasMes - $ventasMesAnterior) / $ventasMesAnterior) * 100, 1)
            : ($ventasMes > 0 ? 100.0 : 0.0);

        $pedidosRegistrados = (int) DB::table('pedidos')
            ->where('created_at', '>=', $inicioMes)
            ->count();

        $pedidosMesAnterior = (int) DB::table('pedidos')
            ->whereBetween('created_at', [$inicioMesAnterior, $finMesAnterior])
            ->count();

        $variacionPedidos = $pedidosMesAnterior > 0
            ? round((($pedidosRegistrados - $pedidosMesAnterior) / $pedidosMesAnterior) * 100, 1)
            : ($pedidosRegistrados > 0 ? 100.0 : 0.0);

        $ticketPromedio = $pedidosRegistrados > 0
            ? round($ventasMes / $pedidosRegistrados, 2)
            : 0.0;

        $pedidosEntregados = (int) DB::table('pedidos')
            ->where('created_at', '>=', $inicioMes)
            ->whereIn('estado', ['ENTREGADO', 'COMPLETADO'])
            ->count();

        $porcentajeEntregados = $pedidosRegistrados > 0
            ? round(($pedidosEntregados / $pedidosRegistrados) * 100)
            : 0;

        // 2. Ventas de los últimos 7 días
        $diasSemana = ['DOM', 'LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB'];
        $ventas7Dias = [];
        $totalSemana = 0;

        for ($i = 6; $i >= 0; $i--) {
            $fecha = Carbon::now()->subDays($i);
            $montoDia = (float) DB::table('facturas')
                ->where('estado', 'EMITIDA')
                ->whereDate('fecha_emision', $fecha->toDateString())
                ->sum('total');

            $totalSemana += $montoDia;
            $ventas7Dias[] = [
                'etiqueta' => $diasSemana[$fecha->dayOfWeek],
                'fecha'    => $fecha->format('d/m'),
                'monto'    => $montoDia,
                'hoy'      => $i === 0,
            ];
        }

        // 3. Inventario crítico (detecta tabla inventario / inventarios / producto_variantes)
        $inventarioCritico = collect();
        $tablaInv = Schema::hasTable('inventario') ? 'inventario' : (Schema::hasTable('inventarios') ? 'inventarios' : null);

        if ($tablaInv) {
            $colStock = Schema::hasColumn($tablaInv, 'stock') ? 'stock' : (Schema::hasColumn($tablaInv, 'cantidad') ? 'cantidad' : 'stock');
            $inventarioCritico = DB::table($tablaInv . ' as i')
                ->join('producto_variantes as pv', 'pv.id', '=', 'i.variante_id')
                ->join('productos as p', 'p.id', '=', 'pv.producto_id')
                ->leftJoin('tiendas as t', 't.id', '=', 'i.tienda_id')
                ->where("i.{$colStock}", '<=', 3)
                ->select(
                    'p.nombre as producto',
                    'pv.talla',
                    'pv.color',
                    't.nombre as tienda',
                    "i.{$colStock} as stock"
                )
                ->orderBy("i.{$colStock}", 'asc')
                ->limit(6)
                ->get();
        } elseif (Schema::hasTable('producto_variantes') && Schema::hasColumn('producto_variantes', 'stock')) {
            $inventarioCritico = DB::table('producto_variantes as pv')
                ->join('productos as p', 'p.id', '=', 'pv.producto_id')
                ->where('pv.stock', '<=', 3)
                ->select(
                    'p.nombre as producto',
                    'pv.talla',
                    'pv.color',
                    DB::raw('NULL as tienda'),
                    'pv.stock as stock'
                )
                ->orderBy('pv.stock', 'asc')
                ->limit(6)
                ->get();
        }

        // 4. Últimos pedidos registrados (obtiene el total desde facturas o columna disponible en pedidos)
        $colTotalPedido = collect(['total', 'total_pagar', 'monto_total', 'subtotal'])
            ->first(fn ($col) => Schema::hasColumn('pedidos', $col));

        $selectPedidos = [
            'ped.id',
            'ped.numero_pedido',
            'ped.estado',
            'ped.created_at',
            't.nombre as tienda',
            $colTotalPedido
                ? DB::raw("COALESCE(f.total, ped.{$colTotalPedido}, 0) as total")
                : DB::raw("COALESCE(f.total, 0) as total"),
        ];

        $ultimosPedidos = DB::table('pedidos as ped')
            ->leftJoin('tiendas as t', 't.id', '=', 'ped.tienda_id')
            ->leftJoin('facturas as f', 'f.pedido_id', '=', 'ped.id')
            ->select($selectPedidos)
            ->orderByDesc('ped.created_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'ventasMes',
            'variacionVentas',
            'pedidosRegistrados',
            'variacionPedidos',
            'ticketPromedio',
            'pedidosEntregados',
            'porcentajeEntregados',
            'ventas7Dias',
            'totalSemana',
            'inventarioCritico',
            'ultimosPedidos'
        ));
    }

    public function dashboardData()
    {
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
            ->select(
                'productos.nombre as pNombre',
                'tallas.nombre as tNombre',
                'colores.nombre as cNombre',
                'variantes_productos.stock'
            )
            ->get();

        return view('admin.dashboard', compact(
            'totalVentas',
            'totalPedidos',
            'promedioIngresos',
            'pedidosEntregado',
            'listaPedidos',
            'listaDesabasto'
        ));
    }
}