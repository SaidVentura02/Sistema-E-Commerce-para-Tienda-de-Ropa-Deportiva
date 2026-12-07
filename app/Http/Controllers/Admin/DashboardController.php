<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use App\Models\Tienda;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $esAdministrador = Auth::user()?->role?->nombre === 'Administrador';

        $inicioMes = Carbon::now()->startOfMonth();
        $inicioMesAnterior = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $finMesAnterior = Carbon::now()->subMonthNoOverflow()->endOfMonth();

        // 1. Indicadores del mes actual y anterior
        $ventasMes = 0.0;
        $variacionVentas = 0.0;
        $ticketPromedio = 0.0;

        if ($esAdministrador) {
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
        }

        $pedidosRegistrados = (int) DB::table('pedidos')->where('created_at', '>=', $inicioMes)->count();
        $pedidosMesAnterior = (int) DB::table('pedidos')->whereBetween('created_at', [$inicioMesAnterior, $finMesAnterior])->count();

        $variacionPedidos = $pedidosMesAnterior > 0
            ? round((($pedidosRegistrados - $pedidosMesAnterior) / $pedidosMesAnterior) * 100, 1)
            : ($pedidosRegistrados > 0 ? 100.0 : 0.0);

        if ($esAdministrador) {
            $ticketPromedio = round((float) DB::table('facturas')->where('estado','EMITIDA')->where('fecha_emision','>=',$inicioMes)->avg('total'),2);
        }

        $pedidosDespachados = (int) DB::table('envios')->whereBetween('fecha_envio', [$inicioMes, now()])->distinct()->count('pedido_id');
        $ventasHoy = $esAdministrador ? (float) DB::table('facturas')->where('estado','EMITIDA')->whereDate('fecha_emision', today())->sum('total') : null;
        $pedidosEntregados = (int) DB::table('pedidos')
            ->where('created_at', '>=', $inicioMes)
            ->whereIn('estado', ['ENTREGADO', 'COMPLETADO'])
            ->count();

        $porcentajeEntregados = $pedidosRegistrados > 0 ? round(($pedidosEntregados / $pedidosRegistrados) * 100) : 0;

        // 2. Ventas de los últimos siete días (solo administrador)
        $diasSemana = ['DOM', 'LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB'];
        $ventas7Dias = [];
        $totalSemana = 0;

        if ($esAdministrador) {
            $ventasPorDia = DB::table('facturas')
                ->where('estado', 'EMITIDA')
                ->whereBetween('fecha_emision', [Carbon::now()->subDays(6)->startOfDay(), Carbon::now()->endOfDay()])
                ->selectRaw('DATE(fecha_emision) as fecha, SUM(total) as monto')
                ->groupByRaw('DATE(fecha_emision)')
                ->pluck('monto', 'fecha');

            for ($i = 6; $i >= 0; $i--) {
                $fecha = Carbon::now()->subDays($i);
                $montoDia = (float) ($ventasPorDia[$fecha->toDateString()] ?? 0);
                $totalSemana += $montoDia;

                $ventas7Dias[] = [
                    'etiqueta' => $diasSemana[$fecha->dayOfWeek],
                    'fecha' => $fecha->format('d/m'),
                    'monto' => $montoDia,
                    'hoy' => $i === 0,
                ];
            }
        }

        // 3. Inventario crítico por sucursal
        $stockMinimo = Configuracion::stockMinimo();
        $tiendasInventario = Tienda::where('activa', true)->orderBy('nombre')->get(['id', 'nombre']);
        $tiendaInventario = $request->integer('tienda_id');
        $estadoInventario = $request->query('estado_stock', '');

        if (!$tiendasInventario->contains('id', $tiendaInventario)) {
            $tiendaInventario = 0;
        }

        if (!in_array($estadoInventario, ['', 'bajo', 'agotado'], true)) {
            $estadoInventario = '';
        }

        $queryInventario = DB::table('inventarios as i')
            ->join('variantes_productos as v', 'v.id', '=', 'i.variante_id')
            ->join('productos as p', 'p.id', '=', 'v.producto_id')
            ->join('tallas as ta', 'ta.id', '=', 'v.talla_id')
            ->join('colores as c', 'c.id', '=', 'v.color_id')
            ->join('tiendas as t', 't.id', '=', 'i.tienda_id')
            ->where('v.activo', true)
            ->where('p.activo', true)
            ->where('t.activa', true)
            ->where('i.stock', '<=', $stockMinimo);

        if ($tiendaInventario > 0) {
            $queryInventario->where('i.tienda_id', $tiendaInventario);
        }

        $alertasInventario = $queryInventario
            ->select('v.id as variante_id', 'v.sku', 'p.nombre as producto', 'ta.nombre as talla', 'c.nombre as color', 't.id as tienda_id', 't.nombre as tienda', 'i.stock')
            ->orderBy('i.stock')
            ->orderBy('p.nombre')
            ->orderBy('v.id')
            ->orderBy('i.tienda_id')
            ->get();

        $totalVariantesCriticas = $alertasInventario->count();
        $totalVariantesAgotadas = $alertasInventario->where('stock', 0)->count();
        $totalVariantesBajas = $alertasInventario->where('stock', '>', 0)->count();

        $inventarioCritico = match ($estadoInventario) {
            'agotado' => $alertasInventario->where('stock', 0)->values(),
            'bajo' => $alertasInventario->where('stock', '>', 0)->values(),
            default => $alertasInventario,
        };

        // 4. Últimos pedidos registrados
        $colTotalPedido = collect(['total', 'total_pagar', 'monto_total', 'subtotal'])
            ->first(fn($col) => Schema::hasColumn('pedidos', $col));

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
            'pedidosDespachados',
            'ventasHoy',
            'porcentajeEntregados',
            'ventas7Dias',
            'totalSemana',
            'inventarioCritico',
            'stockMinimo',
            'totalVariantesCriticas',
            'totalVariantesAgotadas',
            'totalVariantesBajas',
            'tiendasInventario',
            'tiendaInventario',
            'estadoInventario',
            'ultimosPedidos'
        ));
    }
}
