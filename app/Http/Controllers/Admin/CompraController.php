<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Tienda;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Configuracion;
use App\Services\CompraService;
use App\Models\CuentaBancaria;
use App\Services\FinancieroService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraController extends Controller
{
    public function __construct(private CompraService $servicio)
    {
    }

    public function index()
    {
        return view('admin.compras.index');
    }

    public function listado(Request $request)
    {
        $datos = $request->validate([
            'buscar' => 'nullable|string|max:150',
            'proveedor_id' => 'nullable|integer|exists:proveedores,id',
            'tienda_id' => 'nullable|integer|exists:tiendas,id',
            'estado' => 'nullable|in:BORRADOR,PENDIENTE_RECEPCION,RECIBIDA,ANULADA',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
            'historica' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1'
        ]);

        $consulta = Compra::with([
            'proveedor:id,nombre,activo',
            'tienda:id,nombre,activa',
            'usuario:id,name',
            'metodoPago:id,nombre'
        ])->withCount('detalles')->withSum('detalles as unidades', 'cantidad');

        if (!empty($datos['buscar'])) {
            $buscar = trim($datos['buscar']);

            $consulta->where(function ($q) use ($buscar) {
                $q->where('numero_factura_proveedor', 'like', "%$buscar%")
                    ->orWhere('referencia_pago', 'like', "%$buscar%")
                    ->orWhereHas('proveedor', fn($p) => $p->where('nombre', 'like', "%$buscar%"))
                    ->orWhereHas('detalles.variante', function ($v) use ($buscar) {
                        $v->where('sku', 'like', "%$buscar%")
                            ->orWhereHas('producto', fn($p) => $p->where('nombre', 'like', "%$buscar%"));
                    });
            });
        }

        if (!empty($datos['proveedor_id'])) {
            $consulta->where('proveedor_id', $datos['proveedor_id']);
        }

        if (!empty($datos['tienda_id'])) {
            $consulta->where('tienda_id', $datos['tienda_id']);
        }

        if (!empty($datos['desde'])) {
            $consulta->whereDate('fecha_compra', '>=', $datos['desde']);
        }

        if (!empty($datos['hasta'])) {
            $consulta->whereDate('fecha_compra', '<=', $datos['hasta']);
        }

        if (isset($datos['historica'])) {
            $consulta->where('historica', $datos['historica']);
        }

        match ($datos['estado'] ?? null) {
            'BORRADOR' => $consulta->editables(),
            'PENDIENTE_RECEPCION' => $consulta->pendientesRecepcion(),
            'RECIBIDA' => $consulta->recibidas(),
            'ANULADA' => $consulta->where('estado', Compra::ANULADA),
            default => null
        };

        $compras = $consulta->orderByDesc('fecha_compra')->orderByDesc('id')->paginate(20);

        $compras->through(function ($compra) {
            $compra->append(['estado_visible', 'base_imponible']);
            $compra->setAttribute('editable', $compra->esEditable());
            $compra->setAttribute('puede_recibirse', $compra->puedeRecibirse());
            $compra->setAttribute('unidades', (int) $compra->unidades);

            return $compra;
        });

        $resumen = [
            'total' => Compra::count(),
            'borradores' => Compra::editables()->count(),
            'pendientes_recepcion' => Compra::pendientesRecepcion()->count(),
            'recibidas' => Compra::recibidas()->count(),
            'anuladas' => Compra::where('estado', Compra::ANULADA)->count(),
            'historicas' => Compra::historicas()->count(),
            'importe_pagado' => Compra::where('estado_pago', Compra::PAGO_APROBADO)->where('historica', false)->sum('total')
        ];

        return response()->json(['compras' => $compras, 'resumen' => $resumen]);
    }

    public function catalogos(Request $request)
    {
        $datos = $request->validate([
            'fecha_compra' => 'nullable|date_format:Y-m-d|before_or_equal:today'
        ]);

        $fecha = $datos['fecha_compra'] ?? now()->toDateString();

        $tasas = DB::table('tasas_impuesto')->whereDate('vigente_desde', '<=', $fecha)
            ->where(function ($q) use ($fecha) {
                $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $fecha);
            })->orderBy('porcentaje')->get();

        return response()->json([
            'proveedores' => Proveedor::withCount(['productos' => fn($q) => $q->where('proveedores_productos.activo', true)])->orderBy('nombre')->get(['id', 'nombre', 'rtn', 'activo']),
            'tiendas' => Tienda::orderBy('nombre')->get(['id', 'nombre', 'activa']),
            'tasas_impuesto' => $tasas,
            'metodos_pago' => MetodoPago::activos()->permitidos()->orderBy('nombre')->get(),
            'stock_minimo' => Configuracion::stockMinimo(),
            'fecha_actual' => now()->toDateString()
        ]);
    }

    public function mercancia(Request $request, Proveedor $proveedor)
    {
        $datos = $request->validate([
            'tienda_id' => 'required|integer|exists:tiendas,id',
            'buscar' => 'nullable|string|max:150'
        ]);

        if (!$proveedor->activo) {
            throw ValidationException::withMessages(['proveedor' => 'El proveedor seleccionado está inactivo.']);
        }

        if (!Tienda::whereKey($datos['tienda_id'])->where('activa', true)->exists()) {
            throw ValidationException::withMessages(['tienda_id' => 'La sucursal seleccionada está inactiva.']);
        }

        $consulta = DB::table('proveedores_productos as pp')
            ->join('productos as p', 'p.id', '=', 'pp.producto_id')
            ->join('marcas as m', 'm.id', '=', 'p.marca_id')
            ->join('variantes_productos as v', 'v.producto_id', '=', 'p.id')
            ->join('tallas as ta', 'ta.id', '=', 'v.talla_id')
            ->join('colores as c', 'c.id', '=', 'v.color_id')
            ->leftJoin('inventarios as i', function ($join) use ($datos) {
                $join->on('i.variante_id', '=', 'v.id')->where('i.tienda_id', '=', $datos['tienda_id']);
            })
            ->where('pp.proveedor_id', $proveedor->id)
            ->where('pp.activo', true)
            ->where('v.activo', true)
            ->whereExists(function ($q) use ($proveedor) {
                $q->selectRaw('1')->from('proveedores_marcas as pm')
                    ->where('pm.proveedor_id', $proveedor->id)
                    ->whereColumn('pm.marca_id', 'p.marca_id');
            });

        if (!empty($datos['buscar'])) {
            $buscar = trim($datos['buscar']);

            $consulta->where(function ($q) use ($buscar) {
                $q->where('p.nombre', 'like', "%$buscar%")
                    ->orWhere('v.sku', 'like', "%$buscar%")
                    ->orWhere('m.nombre', 'like', "%$buscar%")
                    ->orWhere('ta.nombre', 'like', "%$buscar%")
                    ->orWhere('c.nombre', 'like', "%$buscar%");
            });
        }

        $umbral = Configuracion::stockMinimo();

        $mercancia = $consulta->select(
            'p.id as producto_id', 'p.nombre as producto', 'p.activo as producto_activo',
            'm.nombre as marca', 'p.precio as precio_venta',
            'pp.costo_referencia', 'pp.codigo_proveedor',
            'v.id as variante_id', 'v.sku',
            'ta.nombre as talla', 'c.nombre as color', 'c.codigo_hex',
            'v.stock as stock_total'
        )->selectRaw('COALESCE(i.stock, 0) as stock_sucursal')
            ->orderBy('p.nombre')->orderBy('ta.orden')->orderBy('c.nombre')->get();

        $mercancia->transform(function ($fila) use ($umbral) {
            $fila->stock_sucursal = (int) $fila->stock_sucursal;
            $fila->stock_total = (int) $fila->stock_total;
            $fila->alerta_stock = $fila->stock_sucursal === 0 ? 'agotado' : ($fila->stock_sucursal <= $umbral ? 'bajo' : 'disponible');

            return $fila;
        });

        return response()->json([
            'proveedor' => $proveedor->only(['id', 'nombre']),
            'tienda_id' => (int) $datos['tienda_id'],
            'stock_minimo' => $umbral,
            'mercancia' => $mercancia
        ]);
    }

    public function comparar(Producto $producto)
    {
        $proveedores = DB::table('proveedores_productos as pp')
            ->join('proveedores as pr', 'pr.id', '=', 'pp.proveedor_id')
            ->where('pp.producto_id', $producto->id)
            ->where('pp.activo', true)->where('pr.activo', true)
            ->whereExists(function ($q) use ($producto) {
                $q->selectRaw('1')->from('proveedores_marcas as pm')
                    ->whereColumn('pm.proveedor_id', 'pp.proveedor_id')
                    ->where('pm.marca_id', $producto->marca_id);
            })->select(
                'pr.id', 'pr.nombre', 'pr.telefono', 'pr.correo',
                'pp.costo_referencia', 'pp.codigo_proveedor'
            )->orderByRaw('CASE WHEN pp.costo_referencia IS NULL THEN 1 ELSE 0 END')
            ->orderBy('pp.costo_referencia')->orderBy('pr.nombre')->get();

        return response()->json([
            'producto' => $producto->only(['id', 'nombre', 'precio']),
            'proveedores' => $proveedores,
            'menor_costo' => $proveedores->whereNotNull('costo_referencia')->min('costo_referencia')
        ]);
    }

    public function show(Compra $compra)
    {
        return response()->json(['compra' => $this->prepararCompra($compra)]);
    }

    public function store(Request $request)
    {
        $compra = $this->servicio->registrar($request->all(), (int) $request->user()->id);

        return response()->json([
            'mensaje' => 'Compra registrada correctamente como borrador.',
            'compra' => $this->prepararCompra($compra)
        ], 201);
    }

    public function update(Request $request, Compra $compra)
    {
        $compra = $this->servicio->actualizar($compra->id, $request->all());

        return response()->json([
            'mensaje' => 'Compra actualizada correctamente.',
            'compra' => $this->prepararCompra($compra)
        ]);
    }

    public function anular(Request $request, Compra $compra)
    {
        $datos = $request->validate([
            'motivo' => 'required|string|max:1000'
        ], [
            'motivo.required' => 'Debes indicar el motivo de anulación.',
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.'
        ]);

        $compra = $this->servicio->anular($compra->id, $datos['motivo']);

        return response()->json([
            'mensaje' => 'Compra anulada correctamente.',
            'compra' => $this->prepararCompra($compra)
        ]);
    }

    private function prepararCompra(Compra $compra): Compra
    {
        $compra->load([
            'proveedor:id,nombre,rtn,telefono,correo,activo',
            'tienda:id,nombre,activa',
            'usuario:id,name',
            'receptor:id,name',
            'metodoPago:id,nombre',
            'detalles.variante.producto:id,nombre,marca_id,precio,activo',
            'detalles.variante.producto.marca:id,nombre',
            'detalles.variante.talla:id,nombre',
            'detalles.variante.color:id,nombre,codigo_hex'
        ]);

        $compra->append(['estado_visible', 'base_imponible']);
        $compra->setAttribute('editable', $compra->esEditable());
        $compra->setAttribute('puede_recibirse', $compra->puedeRecibirse());
        $compra->setAttribute('unidades', (int) $compra->detalles->sum('cantidad'));

        $fecha = $compra->fecha_compra->format('Y-m-d');

        $tasas = DB::table('tasas_impuesto')->whereDate('vigente_desde', '<=', $fecha)
            ->where(function ($q) use ($fecha) {
                $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $fecha);
            })->orderByDesc('vigente_desde')->orderByDesc('id')->get();

        foreach ($compra->detalles as $detalle) {
            $detalle->append(['subtotal', 'base_imponible', 'total']);
            $tasa = $tasas->first(fn($t) => (float) $t->porcentaje === (float) $detalle->tasa_impuesto);
            $detalle->setAttribute('tasa_impuesto_id', (float) $detalle->tasa_impuesto === 0.0 ? null : $tasa?->id);
        }

        return $compra;
    }

        //cuentas bancarias disponibles para pagar compras
    public function cuentasBancarias()
    {
        $cuentas = CuentaBancaria::activas()->enLempiras()->orderBy('nombre')->get(['id', 'nombre', 'banco', 'numero_cuenta', 'saldo', 'moneda']);

        return response()->json(['cuentas' => $cuentas]);
    }

    //generacion de referencia bancaria simulada
    public function generarTransferencia(Request $request, Compra $compra, FinancieroService $financiero)
    {
        $datos = $request->validate([
            'cuenta_bancaria_id' => 'required|integer|exists:cuentas_bancarias,id'
        ], [
            'cuenta_bancaria_id.required' => 'Selecciona una cuenta bancaria.',
            'cuenta_bancaria_id.exists' => 'La cuenta bancaria no existe.'
        ]);

        $transferencia = $financiero->generarTransferenciaCompra($compra->id, $datos['cuenta_bancaria_id']);

        return response()->json([
            'mensaje' => 'Referencia bancaria generada correctamente.',
            'transferencia' => $transferencia
        ]);
    }

    //confirmacion del pago
    public function pagar(Request $request, Compra $compra, FinancieroService $financiero)
    {
        $datos = $request->validate([
            'cuenta_bancaria_id' => 'required|integer|exists:cuentas_bancarias,id',
            'metodo_pago_id' => 'required|integer|exists:metodos_pago,id',
            'referencia' => 'nullable|string|max:100',
            'tarjeta' => 'nullable|string|in:SIM-VISA,SIM-MASTERCARD,SIM-AMEX'
        ], [
            'cuenta_bancaria_id.required' => 'Selecciona una cuenta bancaria.',
            'cuenta_bancaria_id.exists' => 'La cuenta bancaria no existe.',
            'metodo_pago_id.required' => 'Selecciona un método de pago.',
            'metodo_pago_id.exists' => 'El método de pago no existe.',
            'tarjeta.in' => 'Selecciona una tarjeta simulada válida.'
        ]);

        $compra = $financiero->pagarCompra($compra->id, $datos['cuenta_bancaria_id'], $datos['metodo_pago_id'], $request->user()->id, $datos['referencia'] ?? null, $datos['tarjeta'] ?? null);

        return response()->json([
            'mensaje' => 'Pago realizado correctamente. La compra está pendiente de recepción.',
            'compra' => $this->prepararCompra($compra),
            'saldo_disponible' => $financiero->saldoDisponible($datos['cuenta_bancaria_id'])
        ]);
    }

    public function recibir(Request $request, Compra $compra)
    {
        $compra = $this->servicio->recibir($compra->id, $request->user()->id);

        return response()->json([
            'mensaje' => 'Mercancía recibida correctamente. El inventario ha sido actualizado.',
            'compra' => $this->prepararCompra($compra)
        ]);
    }

        public function comprobante(Compra $compra)
    {
        return view('admin.compras.comprobante', ['compra' => $this->prepararCompra($compra)]);
    }



}
