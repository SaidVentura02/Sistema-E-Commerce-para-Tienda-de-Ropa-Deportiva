<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventario;
use App\Models\VarianteProducto;
use App\Models\MovimientoInventario;
use App\Models\Configuracion;
use App\Models\Tienda;
use App\Services\InventarioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventarioController extends Controller
{
    public function index()
    {
        return view('admin.inventarios.index');
    }

    //obtener existencias generales y distribucion por sucursal
    public function listado()
    {
        $stockMinimo = Configuracion::stockMinimo();
        $tiendas = Tienda::select('id', 'nombre', 'activa')->orderBy('id')->get();

        $variantes = VarianteProducto::select('id', 'producto_id', 'talla_id', 'color_id', 'sku', 'codigo_barras', 'stock', 'activo')
            ->with(['producto:id,nombre,marca_id,activo', 'producto.marca:id,nombre', 'talla:id,nombre', 'color:id,nombre,codigo_hex', 'inventarios:id,variante_id,tienda_id,stock'])
            ->orderBy('id')
            ->get();

        $variantes->each(function ($variante) use ($stockMinimo) {
            $variante->stock_total = (int) $variante->inventarios->sum('stock');
            $variante->alerta_stock = match (true) {
                !$variante->activo || !$variante->producto->activo => 'inactivo',
                $variante->stock_total === 0 => 'agotado',
                $variante->stock_total <= $stockMinimo => 'bajo',
                default => 'disponible',
            };
        });

        $distribucion = DB::table('inventarios')->select('tienda_id', DB::raw('COUNT(*) as variantes'), DB::raw('SUM(stock) as unidades'))->groupBy('tienda_id')->get()->keyBy('tienda_id');

        $tiendas->each(function ($tienda) use ($distribucion) {
            $tienda->total_variantes = (int) ($distribucion->get($tienda->id)?->variantes ?? 0);
            $tienda->stock_total = (int) ($distribucion->get($tienda->id)?->unidades ?? 0);
        });

        return response()->json([
            'stock_minimo' => $stockMinimo,
            'stock_total' => $variantes->sum('stock_total'),
            'total_variantes' => $variantes->count(),
            'total_movimientos' => MovimientoInventario::count(),
            'tiendas' => $tiendas,
            'variantes' => $variantes,
        ]);
    }

    //consultar existencias de una variante
    public function show(VarianteProducto $variante)
    {
        $variante->load(['producto:id,nombre,activo', 'talla:id,nombre', 'color:id,nombre,codigo_hex', 'inventarios']);

        $inventarios = $variante->inventarios->keyBy('tienda_id');
        $tiendas = Tienda::select('id', 'nombre', 'activa')->orderBy('id')->get();

        $tiendas->each(function ($tienda) use ($inventarios) {
            $tienda->stock = (int) ($inventarios->get($tienda->id)?->stock ?? 0);
            $tienda->asignada = $inventarios->has($tienda->id);
        });

        return response()->json([
            'variante' => $variante,
            'tiendas' => $tiendas,
            'stock_minimo' => Configuracion::stockMinimo(),
        ]);
    }

    //ajustar existencias segun conteo fisico
    public function ajustar(Request $request, VarianteProducto $variante, InventarioService $inventario)
    {
        $data = $request->validate([
            'tienda_id' => ['required', 'integer', Rule::exists('tiendas', 'id')->where('activa', true)],
            'stock_esperado' => 'required|integer|min:0|max:2147483647',
            'stock' => 'required|integer|min:0|max:999999',
            'motivo' => 'required|string|max:150',
        ]);

        $movimiento = $inventario->ajustarStock($variante->id, $data['tienda_id'], $data['stock'], $request->user()->id, $data['motivo'], $data['stock_esperado']);

        return response()->json([
            'mensaje' => 'Existencias ajustadas correctamente.',
            'movimiento' => $movimiento,
        ]);
    }

    //registrar salidas de mercancia
    public function salida(Request $request, VarianteProducto $variante, InventarioService $inventario)
    {
        $destinosPermitidos = [
            'DANOS' => ['DESECHO', 'OTRO'],
            'PERDIDA' => ['DESCONOCIDO'],
            'DEVOLUCION_PROVEEDOR' => ['PROVEEDOR'],
            'DONACION' => ['PERSONA', 'ORGANIZACION'],
            'USO_INTERNO' => ['DEPARTAMENTO'],
            'OTROS' => ['OTRO'],
        ];

        $data = $request->validate([
            'tienda_id' => ['required', 'integer', Rule::exists('tiendas', 'id')->where('activa', true)],
            'cantidad' => 'required|integer|min:1|max:999999',
            'motivo_salida' => ['required', Rule::in(array_keys($destinosPermitidos))],
            'stock_esperado' => 'required|integer|min:0|max:2147483647',
            'destino' => 'required|string|max:150',
            'destinatario' => 'nullable|string|max:150',
            'motivo' => 'required|string|max:150',
        ]);

        if (!in_array($data['destino'], $destinosPermitidos[$data['motivo_salida']], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['destino' => 'El destino no corresponde al motivo de salida seleccionado.']);
        }

        if (!in_array($data['destino'], ['DESECHO', 'DESCONOCIDO'], true) && empty(trim($data['destinatario'] ?? ''))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['destinatario' => 'Debes identificar el destinatario de la mercancía.']);
        }

        $datosSalida = [
            'motivo_salida' => $data['motivo_salida'],
            'destino' => $data['destino'],
            'destinatario' => in_array($data['destino'], ['DESECHO', 'DESCONOCIDO'], true) ? null : trim($data['destinatario']),
        ];

        $movimiento = $inventario->registrarSalida($variante->id, $data['tienda_id'], $data['cantidad'], $request->user()->id, $data['motivo'], 'AJUSTE', null, $datosSalida, $data['stock_esperado']);

        return response()->json([
            'mensaje' => 'Salida de mercancía registrada correctamente.',
            'movimiento' => $movimiento,
        ]);
    }

    //trasladar mercancia entre sucursales
    public function trasladar(Request $request, VarianteProducto $variante, InventarioService $inventario)
    {
        $data = $request->validate([
            'tienda_origen_id' => ['required', 'integer', Rule::exists('tiendas', 'id')->where('activa', true)],
            'tienda_destino_id' => ['required', 'integer', 'different:tienda_origen_id', Rule::exists('tiendas', 'id')->where('activa', true)],
            'cantidad' => 'required|integer|min:1|max:999999',
            'motivo' => 'required|string|max:150',
            'stock_origen_esperado' => 'required|integer|min:0|max:2147483647',
            'stock_destino_esperado' => 'required|integer|min:0|max:2147483647',
        ]);

        $traslado = $inventario->trasladarStock($variante->id, $data['tienda_origen_id'], $data['tienda_destino_id'], $data['cantidad'], $request->user()->id, $data['motivo'], $data['stock_origen_esperado'], $data['stock_destino_esperado']);

        return response()->json([
            'mensaje' => 'Mercancía trasladada correctamente.',
            'traslado' => $traslado,
        ]);
    }

    //consultar historial de movimientos
    public function movimientos(Request $request)
    {
        $data = $request->validate([
            'variante_id' => 'nullable|integer|exists:variantes_productos,id',
            'tienda_id' => 'nullable|integer|exists:tiendas,id',
            'tipo' => 'nullable|in:COMPRA,VENTA,GARANTIA,AJUSTE,SALIDA,TRASLADO',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), ['after_or_equal:desde'])],
            'buscar' => 'nullable|string|max:150',
            'detalle_id' => 'nullable|integer|exists:movimientos_inventario,id',
            'page' => 'nullable|integer|min:1',
        ]);

        $relaciones = ['variante:id,producto_id,talla_id,color_id,sku', 'variante.producto:id,nombre', 'variante.talla:id,nombre', 'variante.color:id,nombre', 'usuario:id,name', 'tienda:id,nombre'];

        //consultar detalle individual y movimientos relacionados
        if (!empty($data['detalle_id'])) {
            $movimiento = MovimientoInventario::with($relaciones)->findOrFail($data['detalle_id']);
            $relacionados = collect();

            if (str_starts_with($movimiento->referencia ?? '', 'TR-')) {
                $relacionados = MovimientoInventario::with($relaciones)->where('referencia', $movimiento->referencia)->where('variante_id', $movimiento->variante_id)->orderBy('cantidad')->get();
            }

            return response()->json([
                'movimiento' => $movimiento,
                'relacionados' => $relacionados,
            ]);
        }

        $query = MovimientoInventario::with($relaciones);

        if (!empty($data['variante_id'])) {
            $query->where('variante_id', $data['variante_id']);
        }

        if (!empty($data['tienda_id'])) {
            $query->where('tienda_id', $data['tienda_id']);
        }

        //clasificar movimientos segun su procedencia
        if (!empty($data['tipo'])) {
            switch ($data['tipo']) {
                case 'TRASLADO':
                    $query->where('referencia', 'like', 'TR-%');
                    break;
                case 'SALIDA':
                    $query->where('tipo', 'AJUSTE')->whereNotNull('motivo_salida');
                    break;
                case 'AJUSTE':
                    $query->where('tipo', 'AJUSTE')->whereNull('motivo_salida')->where(fn($q) => $q->whereNull('referencia')->orWhere('referencia', 'not like', 'TR-%'));
                    break;
                default:
                    $query->where('tipo', $data['tipo']);
                    break;
            }
        }

        if (!empty($data['desde'])) {
            $query->whereDate('created_at', '>=', $data['desde']);
        }

        if (!empty($data['hasta'])) {
            $query->whereDate('created_at', '<=', $data['hasta']);
        }

        //buscar por producto, sku, referencia, motivo o destinatario
        if (!empty(trim($data['buscar'] ?? ''))) {
            $termino = '%' . trim($data['buscar']) . '%';

            $query->where(function ($q) use ($termino) {
                $q->where('referencia', 'like', $termino)
                    ->orWhere('motivo', 'like', $termino)
                    ->orWhere('destinatario', 'like', $termino)
                    ->orWhereHas('variante', function ($v) use ($termino) {
                        $v->where('sku', 'like', $termino)
                            ->orWhereHas('producto', fn($p) => $p->where('nombre', 'like', $termino));
                    });
            });
        }

        return response()->json($query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString());
    }
}