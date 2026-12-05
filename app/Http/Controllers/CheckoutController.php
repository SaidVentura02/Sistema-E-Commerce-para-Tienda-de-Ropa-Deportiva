<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\UbicacionApiController;
use App\Models\VarianteProducto;
use App\Services\InventarioService;
use App\Services\SucursalService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutController extends Controller
{
    public function index()
    {
        $carrito = session('carrito', []);
        if (empty($carrito)) {
            return redirect()->route('carrito.index')
                ->with('error', 'Tu carrito está vacío. Agrega productos antes de finalizar compra.');
        }

        $items = collect($carrito);
        $sucursalId = app(SucursalService::class)->id();
        $unidades = $items->sum('cantidad');
        $usuario = Auth::user();

        $calculo = $this->calcularTotalesConDescuentos($items, $usuario->id);

        $subtotal = $calculo['subtotal_neto'];
        $subtotalOriginal = $calculo['subtotal_original'];
        $ahorroOfertas = $calculo['ahorro_ofertas'];
        $descuento = $calculo['descuento_cliente'];
        $motivoDescuento = $calculo['motivo_descuento'];
        $isv = $calculo['isv'];
        $total = $calculo['total'];

        $gruposPorTienda = $items->groupBy('tienda_id');

        $direccionPrincipal = DB::table('direcciones as dc')
            ->leftJoin('municipios as m', 'dc.municipio_id', '=', 'm.id')
            ->leftJoin('departamentos as d', 'm.departamento_id', '=', 'd.id')
            ->where('dc.user_id', $usuario->id)
            ->orderByDesc('dc.es_principal')
            ->orderByDesc('dc.id')
            ->select(
                'dc.*',
                'm.nombre as municipio_nombre',
                'd.nombre as departamento_nombre'
            )
            ->first();

        $departamentos = DB::table('departamentos')
            ->whereIn('nombre', ['Francisco Morazán', 'Cortés', 'Atlántida', 'Comayagua'])
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        $municipiosPorDepto = DB::table('municipios')
            ->whereIn('departamento_id', $departamentos->pluck('id'))
            ->orderBy('nombre')
            ->get(['id', 'departamento_id', 'nombre'])
            ->groupBy('departamento_id');

        $tiendas = DB::table('tiendas as t')
            ->leftJoin('municipios as m', 't.municipio_id', '=', 'm.id')
            ->leftJoin('departamentos as d', 'm.departamento_id', '=', 'd.id')
            ->where('t.activa', true)
            ->where('t.id', $sucursalId)
            ->orderBy('t.id')
            ->select(
                't.id',
                't.nombre',
                't.razon_social',
                't.direccion',
                't.telefono',
                't.correo',
                'm.nombre as municipio_nombre',
                'd.nombre as departamento_nombre'
            )
            ->get();

        $tiendasIdsCarrito = $gruposPorTienda->keys()->map(fn ($id) => (int) $id)->all();

        return view('tienda.checkout', compact(
            'carrito',
            'unidades',
            'subtotal',
            'subtotalOriginal',
            'ahorroOfertas',
            'descuento',
            'motivoDescuento',
            'isv',
            'total',
            'gruposPorTienda',
            'usuario',
            'direccionPrincipal',
            'departamentos',
            'municipiosPorDepto',
            'tiendas',
            'tiendasIdsCarrito'
        ));
    }

    public function procesar(Request $request)
    {
        $carrito = session('carrito', []);
        if (empty($carrito)) {
            return response()->json([
                'ok'      => false,
                'mensaje' => 'El carrito está vacío.',
            ], 422);
        }

        $sucursalId = app(SucursalService::class)->id();

        try {
            $data = $request->validate([
                'tipo_entrega'     => 'required|in:DOMICILIO,RETIRO_TIENDA',
                'tienda_retiro_id' => 'required_if:tipo_entrega,RETIRO_TIENDA|nullable|integer|in:' . $sucursalId,
                'direccion_id'     => 'nullable|integer',
                'nombre_recibe'    => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:150',
                'telefono'         => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:20',
                'departamento'     => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:100',
                'ciudad'           => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:100',
                'direccion_exacta' => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:255',
                'latitud'          => 'nullable|numeric',
                'longitud'         => 'nullable|numeric',
                'es_principal'     => 'nullable|boolean',
                'nombre_fiscal'    => 'required|string|max:150',
                'rtn_fiscal'       => 'nullable|string|max:20',
                'correo_fiscal'    => 'required|email|max:150',
                'metodo_pago'      => 'required|in:tarjeta,transferencia',
                'tarjeta_titular'       => 'required_if:metodo_pago,tarjeta|nullable|string|max:100',
                'tarjeta_numero'        => 'required_if:metodo_pago,tarjeta|nullable|string|max:20',
                'tarjeta_expiracion'    => 'required_if:metodo_pago,tarjeta|nullable|string|max:7',
                'tarjeta_cvv'           => 'required_if:metodo_pago,tarjeta|nullable|string|max:4',
                'transferencia_banco'      => 'required_if:metodo_pago,transferencia|nullable|string|max:100',
                'transferencia_referencia' => 'required_if:metodo_pago,transferencia|nullable|string|max:50',
                'transferencia_titular'    => 'required_if:metodo_pago,transferencia|nullable|string|max:120',
                'transferencia_fecha'      => 'required_if:metodo_pago,transferencia|nullable|date',
            ], [
                'tienda_retiro_id.required_if' => 'Debes seleccionar una sucursal para retirar tu pedido.',
                'tienda_retiro_id.in'          => 'La sucursal de retiro debe coincidir con la sucursal seleccionada.',
                'nombre_recibe.required_if'    => 'Ingresa el nombre de quien recibe el pedido.',
                'telefono.required_if'         => 'Ingresa un número de teléfono de contacto.',
                'departamento.required_if'     => 'Selecciona el departamento de entrega.',
                'ciudad.required_if'           => 'Selecciona la ciudad o municipio de entrega.',
                'direccion_exacta.required_if' => 'Marca tu ubicación exacta en el mapa.',
                'nombre_fiscal.required'       => 'Ingresa el nombre o razón social para facturar.',
                'correo_fiscal.required'       => 'Ingresa el correo electrónico para confirmación.',
                'correo_fiscal.email'          => 'El correo electrónico fiscal no tiene un formato válido.',
                'tarjeta_titular.required_if'  => 'Ingresa el nombre del titular de la tarjeta.',
                'tarjeta_numero.required_if'   => 'Ingresa el número de tarjeta.',
                'tarjeta_expiracion.required_if' => 'Ingresa la fecha de expiración de la tarjeta.',
                'tarjeta_cvv.required_if'      => 'Ingresa el código de seguridad CVV.',
                'transferencia_banco.required_if'      => 'Selecciona el banco desde donde realizaste la transferencia.',
                'transferencia_referencia.required_if' => 'Ingresa el número de referencia de la transferencia.',
                'transferencia_titular.required_if'    => 'Ingresa el titular de la cuenta origen.',
                'transferencia_fecha.required_if'      => 'Selecciona la fecha de la transferencia.',
            ]);
        } catch (ValidationException $ve) {
            $primerError = collect($ve->errors())->flatten()->first() ?: 'Revisa los campos obligatorios.';
            return response()->json([
                'ok'      => false,
                'mensaje' => $primerError,
                'errors'  => $ve->errors(),
            ], 422);
        }

        if ($data['tipo_entrega'] === 'DOMICILIO' && (empty($data['latitud']) || empty($data['longitud']))) {
            return response()->json([
                'ok'      => false,
                'mensaje' => 'Selecciona tu ubicación exacta en el mapa antes de continuar.',
                'errors'  => ['direccion_exacta' => ['Selecciona tu ubicación exacta en el mapa antes de continuar.']],
            ], 422);
        }

        $userId = Auth::id();
        $items = collect($carrito);
        if ($items->contains(fn($item) => (int) ($item['tienda_id'] ?? 0) !== $sucursalId)) {
            return response()->json(['ok' => false, 'mensaje' => 'El carrito contiene productos de otra sucursal. Regresa al carrito y verifica tu selección.'], 422);
        }
        $calculoGlobal = $this->calcularTotalesConDescuentos($items, $userId);
        $descuentoRegla = $calculoGlobal['descuento_regla'];

        $existeCaiActivo = DB::table('cai_rangos')->where('tienda_id', $sucursalId)->where('activo', true)->whereDate('fecha_limite_emision', '>=', today())->whereColumn('numero_actual', '<', 'rango_final')->exists();
        if (!$existeCaiActivo) {
            return response()->json(['ok' => false, 'mensaje' => 'Esta sucursal no tiene facturación disponible actualmente. Contacta con atención al cliente.'], 422);
        }

        try {
            $primerFacturaId = DB::transaction(function () use ($items, $data, $userId, $descuentoRegla, $sucursalId) {
                $direccionId = null;
                if ($data['tipo_entrega'] === 'DOMICILIO') {
                    $direccionId = app(UbicacionApiController::class)->registrarDireccion($userId, $data);
                }

                $tasaImpuestoId = $this->resolverTasaImpuestoId();
                $metodoPagoId = $this->resolverMetodoPagoId($data['metodo_pago']);

                $grupos = collect([$sucursalId => $items]);
                $facturasCreadas = [];

                foreach ($grupos as $tiendaId => $itemsTienda) {
                    $subNetoTienda = round($itemsTienda->sum(fn ($i) => (float) $i['precio'] * (int) $i['cantidad']), 2);

                    $porcentajeRegla = $descuentoRegla ? (float) $descuentoRegla->porcentaje : 0.0;
                    $descClienteTienda = $porcentajeRegla > 0
                        ? round($subNetoTienda * ($porcentajeRegla / 100), 2)
                        : 0.0;

                    $baseGravadaTienda = max(0, round($subNetoTienda - $descClienteTienda, 2));
                    $isvTienda = round($baseGravadaTienda * 0.15, 2);
                    // Cumple chk_facturas_total: total = subtotal - descuentos + isv
                    $totalTienda = round($subNetoTienda - $descClienteTienda + $isvTienda, 2);

                    $pedidoId = DB::table('pedidos')->insertGetId([
                        'user_id'       => $userId,
                        'tienda_id'     => $tiendaId,
                        'direccion_id'  => $direccionId,
                        'numero_pedido' => 'SC-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                        'tipo_entrega'  => $data['tipo_entrega'],
                        'estado'        => 'CONFIRMADO',
                        'costo_envio'   => 0,
                        'fecha_pedido'  => now(),
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);

                    $caiRango = DB::table('cai_rangos')
                        ->where('tienda_id', $tiendaId)
                        ->where('activo', true)
                        ->whereDate('fecha_limite_emision', '>=', today())
                        ->whereColumn('numero_actual', '<', 'rango_final')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->first();

                    if (!$caiRango) {
                        throw new \RuntimeException('No se encontró un rango CAI activo disponible.');
                    }

                    $nuevoCorrelativo = (int) $caiRango->numero_actual + 1;
                    if ($nuevoCorrelativo < (int) $caiRango->rango_inicial) {
                        $nuevoCorrelativo = (int) $caiRango->rango_inicial;
                    }
                    if ($nuevoCorrelativo > (int) $caiRango->rango_final) {
                        throw new \RuntimeException('Se alcanzó el rango máximo de facturación del CAI activo.');
                    }

                    DB::table('cai_rangos')->where('id', $caiRango->id)->update([
                        'numero_actual' => $nuevoCorrelativo,
                        'updated_at'    => now(),
                    ]);

                    $facturaData = [
                        'pedido_id'        => $pedidoId,
                        'cai_rango_id'     => $caiRango->id,
                        'correlativo'      => $nuevoCorrelativo,
                        'fecha_emision'    => now(),
                        'rtn_cliente'      => !empty($data['rtn_fiscal']) ? $data['rtn_fiscal'] : 'CF',
                        'nombre_cliente'   => $data['nombre_fiscal'],
                        'tasa_impuesto_id' => $tasaImpuestoId,
                        'subtotal'         => $subNetoTienda,
                        'descuentos'       => $descClienteTienda,
                        'isv'              => $isvTienda,
                        'total'            => $totalTienda,
                        'estado'           => 'EMITIDA',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ];

                    if (Schema::hasColumn('facturas', 'descuento_id')) {
                        $facturaData['descuento_id'] = $descuentoRegla->id ?? null;
                    }

                    $facturaId = DB::table('facturas')->insertGetId($facturaData);

                    $tieneFacturaDetalles = Schema::hasTable('factura_detalles');

                    foreach ($itemsTienda as $item) {
                        $variante = app(InventarioService::class)->descontarStock((int) $item['variante_id'], (int) $item['cantidad'], (int) $userId, (int) $tiendaId, 'PEDIDO-' . $pedidoId);

                        $precioFinal = (float) $item['precio'];
                        $precioOrig = !empty($item['precio_original']) && (float) $item['precio_original'] > $precioFinal
                            ? (float) $item['precio_original']
                            : null;

                        DB::table('pedidos_detalles')->insert([
                            'pedido_id'       => $pedidoId,
                            'variante_id'     => $variante->id,
                            'cantidad'        => $item['cantidad'],
                            'precio_unitario' => $precioFinal,
                            'descuento'       => 0,
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ]);

                        if ($tieneFacturaDetalles) {
                            $descTexto = trim($item['nombre'] . ' (' . ($item['talla'] ?? '') . ' · ' . ($item['color'] ?? '') . ')');
                            if ($precioOrig) {
                                $descTexto .= ' [OFERTA · Antes: L ' . number_format($precioOrig, 2) . ']';
                            }

                            $filaDetalle = [
                                'factura_id'      => $facturaId,
                                'descripcion'     => $descTexto,
                                'cantidad'        => $item['cantidad'],
                                'precio_unitario' => $precioFinal,
                            ];
                            if (Schema::hasColumn('factura_detalles', 'variante_id')) {
                                $filaDetalle['variante_id'] = $variante->id;
                            }
                            if (Schema::hasColumn('factura_detalles', 'descuento')) {
                                $filaDetalle['descuento'] = 0;
                            }
                            if (Schema::hasColumn('factura_detalles', 'subtotal')) {
                                $filaDetalle['subtotal'] = round($precioFinal * (int) $item['cantidad'], 2);
                            }
                            if (Schema::hasColumn('factura_detalles', 'created_at')) {
                                $filaDetalle['created_at'] = now();
                                $filaDetalle['updated_at'] = now();
                            }
                            DB::table('factura_detalles')->insert($filaDetalle);
                        }

                    }

                    if ($data['metodo_pago'] === 'tarjeta') {
                        $ultimos4 = substr(preg_replace('/\D/', '', (string) $data['tarjeta_numero']), -4);
                        $referenciaPago = 'TARJ-****' . $ultimos4 . '-' . strtoupper(Str::random(5));
                    } else {
                        $banco = trim((string) $data['transferencia_banco']);
                        $ref = trim((string) $data['transferencia_referencia']);
                        $referenciaPago = "TRF [{$banco}] #{$ref}";
                    }

                    DB::table('pagos')->insert([
                        'pedido_id'      => $pedidoId,
                        'metodo_pago_id' => $metodoPagoId,
                        'monto'          => $totalTienda,
                        'estado'         => 'COMPLETADO',
                        'referencia'     => $referenciaPago,
                        'fecha_pago'     => now(),
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);

                    $facturasCreadas[] = $facturaId;
                }

                return $facturasCreadas[0];
            });

            session()->forget('carrito');

            return response()->json([
                'ok'           => true,
                'mensaje'      => 'Compra realizada con éxito.',
                'redirect_url' => route('factura.sar', $primerFacturaId),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'mensaje' => collect($e->errors())->flatten()->first() ?? 'Verifica las existencias de tu carrito.',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'mensaje' => 'No se pudo completar la compra. Verifica tu carrito e inténtalo nuevamente.'], 422);
        }
    }

    /**
     * Calcula subtotales y evalúa los 3 tipos de descuentos de la BD:
     * 1. Ofertas de producto (precio_original vs precio_oferta)
     * 2. Edad (Cuarta Edad >= 80 -> 30%, Tercera Edad 60-79 -> 25%)
     * 3. Cumpleaños (Mes y día de nacimiento == hoy -> 10%)
     */
    private function calcularTotalesConDescuentos($items, int $userId): array
    {
        $subtotalOriginal = 0.0;
        $subtotalNeto = 0.0;

        foreach ($items as $item) {
            $cant = (int) $item['cantidad'];
            $precioActual = (float) $item['precio'];
            $precioAntes = !empty($item['precio_original']) && (float) $item['precio_original'] > $precioActual
                ? (float) $item['precio_original']
                : $precioActual;

            $subtotalOriginal += $precioAntes * $cant;
            $subtotalNeto += $precioActual * $cant;
        }

        $subtotalOriginal = round($subtotalOriginal, 2);
        $subtotalNeto = round($subtotalNeto, 2);
        $ahorroOfertas = max(0, round($subtotalOriginal - $subtotalNeto, 2));

        $descuentoRegla = $this->obtenerDescuentoCliente($userId);
        $porcentaje = $descuentoRegla ? (float) $descuentoRegla->porcentaje : 0.0;
        $descuentoCliente = $porcentaje > 0
            ? round($subtotalNeto * ($porcentaje / 100), 2)
            : 0.0;

        $baseGravable = max(0, round($subtotalNeto - $descuentoCliente, 2));
        $isv = round($baseGravable * 0.15, 2);
        $total = round($baseGravable + $isv, 2);

        return [
            'subtotal_original' => $subtotalOriginal,
            'subtotal_neto'     => $subtotalNeto,
            'ahorro_ofertas'    => $ahorroOfertas,
            'descuento_regla'   => $descuentoRegla,
            'descuento_cliente' => $descuentoCliente,
            'motivo_descuento'  => $descuentoRegla->nombre ?? null,
            'isv'               => $isv,
            'total'             => $total,
        ];
    }

    private function obtenerDescuentoCliente(int $userId): ?object
    {
        if (!Schema::hasTable('descuentos') || !Schema::hasTable('clientes')) {
            return null;
        }

        $fechaNacStr = DB::table('clientes')
            ->where('user_id', $userId)
            ->value('fecha_nacimiento');

        if (!$fechaNacStr) {
            return null;
        }

        $fechaNac = Carbon::parse($fechaNacStr);
        $hoy = Carbon::today();
        $edad = $fechaNac->age;
        $esCumpleanos = ($fechaNac->month === $hoy->month && $fechaNac->day === $hoy->day);

        $reglasActivas = DB::table('descuentos')
            ->where('activo', true)
            ->orderByDesc('porcentaje')
            ->get();

        foreach ($reglasActivas as $regla) {
            if ($regla->tipo === 'EDAD') {
                $cumpleMin = is_null($regla->edad_min) || $edad >= (int) $regla->edad_min;
                $cumpleMax = is_null($regla->edad_max) || $edad <= (int) $regla->edad_max;
                if ($cumpleMin && $cumpleMax) {
                    return $regla;
                }
            } elseif ($regla->tipo === 'CUMPLEANOS' && $esCumpleanos) {
                return $regla;
            }
        }

        return null;
    }

    private function resolverTasaImpuestoId(): int
    {
        $query = DB::table('tasas_impuesto');
        if (Schema::hasColumn('tasas_impuesto', 'activo')) {
            $query->where('activo', true);
        } elseif (Schema::hasColumn('tasas_impuesto', 'activa')) {
            $query->where('activa', true);
        }

        if (Schema::hasColumn('tasas_impuesto', 'porcentaje')) {
            $id15 = (clone $query)->where('porcentaje', 15)->value('id');
            if ($id15) {
                return (int) $id15;
            }
        }

        $id = $query->value('id') ?? DB::table('tasas_impuesto')->value('id');
        if ($id) {
            return (int) $id;
        }

        $insert = ['created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('tasas_impuesto', 'nombre')) {
            $insert['nombre'] = 'ISV 15%';
        }
        if (Schema::hasColumn('tasas_impuesto', 'porcentaje')) {
            $insert['porcentaje'] = 15.00;
        }
        if (Schema::hasColumn('tasas_impuesto', 'activo')) {
            $insert['activo'] = true;
        }

        return (int) DB::table('tasas_impuesto')->insertGetId($insert);
    }

    private function resolverMetodoPagoId(string $metodo): int
    {
        $busqueda = $metodo === 'tarjeta' ? 'tarjeta' : 'transferencia';
        $colNombre = Schema::hasColumn('metodos_pago', 'nombre') ? 'nombre' : null;

        if ($colNombre) {
            $id = DB::table('metodos_pago')
                ->where($colNombre, 'like', "%{$busqueda}%")
                ->value('id');

            if ($id) {
                return (int) $id;
            }

            $etiqueta = $metodo === 'tarjeta' ? 'Tarjeta de Crédito / Débito' : 'Transferencia Bancaria';
            $insert = [$colNombre => $etiqueta];
            if (Schema::hasColumn('metodos_pago', 'activo')) {
                $insert['activo'] = true;
            }
            if (Schema::hasColumn('metodos_pago', 'created_at')) {
                $insert['created_at'] = now();
                $insert['updated_at'] = now();
            }

            return (int) DB::table('metodos_pago')->insertGetId($insert);
        }

        $id = DB::table('metodos_pago')->value('id');
        if (!$id) {
            throw new \RuntimeException('No existen métodos de pago configurados en metodos_pago.');
        }

        return (int) $id;
    }
}