<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\UbicacionApiController;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index()
    {
        $carrito = session('carrito', []);
        if (empty($carrito)) {
            return redirect()->route('carrito.index')
                ->with('error', 'Tu carrito está vacío. Agrega productos antes de finalizar la compra.');
        }

        $gruposPorTienda = collect($carrito)->groupBy('tienda_id');
        $subtotal = collect($carrito)->sum(fn ($i) => $i['precio'] * $i['cantidad']);
        $isv = round($subtotal * 0.15, 2);
        $total = round($subtotal + $isv, 2);
        $unidades = collect($carrito)->sum('cantidad');

        return view('tienda.checkout', compact('carrito', 'gruposPorTienda', 'subtotal', 'isv', 'total', 'unidades'));
    }

    public function procesar(Request $request, InventarioService $inventarioService, UbicacionApiController $ubicacionApi)
    {
        $carrito = session('carrito', []);
        if (empty($carrito)) {
            return response()->json(['ok' => false, 'mensaje' => 'El carrito está vacío.'], 422);
        }

        $data = $request->validate([
            'tipo_entrega'     => 'required|in:DOMICILIO,RETIRO_TIENDA',
            'direccion_id'     => 'nullable|integer|exists:direcciones,id',
            'nombre_recibe'    => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:150',
            'telefono'         => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:20',
            'departamento'     => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:100',
            'ciudad'           => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:100',
            'direccion_exacta' => 'required_if:tipo_entrega,DOMICILIO|nullable|string|max:300',
            'latitud'          => 'nullable|numeric|between:-90,90',
            'longitud'         => 'nullable|numeric|between:-180,180',
            'es_principal'     => 'nullable|boolean',
            'nombre_fiscal'    => 'required|string|max:150',
            'rtn_fiscal'       => 'nullable|string|max:20',
            'correo_fiscal'    => 'required|email|max:150',
            'metodo_pago'      => 'required|in:tarjeta,transferencia,contra_entrega',
        ]);

        $userId = Auth::id() ?? User::value('id');
        if (!$userId) {
            return response()->json(['ok' => false, 'mensaje' => 'No hay usuarios registrados en la base de datos.'], 422);
        }

        try {
            $ultimaFacturaId = DB::transaction(function () use ($carrito, $data, $userId, $inventarioService, $ubicacionApi) {
                $direccionId = $data['tipo_entrega'] === 'DOMICILIO'
                    ? $ubicacionApi->registrarDireccion((int) $userId, $data)
                    : null;

                $tasaImpuestoId = DB::table('tasas_impuesto')->value('id')
                    ?? DB::table('tasas_impuesto')->insertGetId([
                        'nombre'     => 'ISV 15%',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                $tablaDetalle = Schema::hasTable('factura_detalles') ? 'factura_detalles' : 'detalle_facturas';
                $colsDetalle = array_flip(Schema::getColumnListing($tablaDetalle));
                $facturaGeneradaId = null;

                foreach (collect($carrito)->groupBy('tienda_id') as $tiendaId => $itemsTienda) {
                    foreach ($itemsTienda as $item) {
                        $inventarioService->descontarStock((int) $item['variante_id'], (int) $item['cantidad'], (int) $userId);
                    }

                    $pedidoId = DB::table('pedidos')->insertGetId([
                        'user_id'       => $userId,
                        'tienda_id'     => $tiendaId,
                        'direccion_id'  => $direccionId,
                        'numero_pedido' => 'PED-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                        'tipo_entrega'  => $data['tipo_entrega'],
                        'estado'        => 'CONFIRMADO',
                        'costo_envio'   => 0,
                        'fecha_pedido'  => now(),
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);

                    $cai = DB::table('cai_rangos')->where('tienda_id', $tiendaId)->where('activo', true)->lockForUpdate()->first()
                        ?? DB::table('cai_rangos')->where('activo', true)->lockForUpdate()->first();

                    if (!$cai) {
                        throw ValidationException::withMessages(['cai' => 'No existe un rango CAI activo configurado.']);
                    }

                    $siguiente = max(((int) $cai->numero_actual) + 1, (int) $cai->rango_inicial);
                    if ($siguiente > (int) $cai->rango_final) {
                        throw ValidationException::withMessages(['cai' => 'El rango CAI autorizado alcanzó su límite final.']);
                    }

                    DB::table('cai_rangos')->where('id', $cai->id)->update([
                        'numero_actual' => $siguiente,
                        'updated_at'    => now(),
                    ]);

                    $subtotal = round((float) $itemsTienda->sum(fn ($i) => $i['precio'] * $i['cantidad']), 2);
                    $isv = round($subtotal * 0.15, 2);
                    $total = round($subtotal + $isv, 2);

                    $facturaId = DB::table('facturas')->insertGetId([
                        'pedido_id'        => $pedidoId,
                        'cai_rango_id'     => $cai->id,
                        'correlativo'      => $siguiente,
                        'fecha_emision'    => now(),
                        'rtn_cliente'      => $data['rtn_fiscal'] ?: null,
                        'nombre_cliente'   => $data['nombre_fiscal'],
                        'tasa_impuesto_id' => $tasaImpuestoId,
                        'subtotal'         => $subtotal,
                        'descuentos'       => 0,
                        'isv'              => $isv,
                        'total'            => $total,
                        'estado'           => 'EMITIDA',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);

                    foreach ($itemsTienda as $item) {
                        $lineaSub = round((float) ($item['precio'] * $item['cantidad']), 2);
                        $lineaIsv = round($lineaSub * 0.15, 2);

                        $fila = array_intersect_key([
                            'factura_id'      => $facturaId,
                            'variante_id'     => $item['variante_id'],
                            'descripcion'     => "{$item['nombre']} ({$item['talla']} / {$item['color']})",
                            'cantidad'        => $item['cantidad'],
                            'precio_unitario' => $item['precio'],
                            'subtotal'        => $lineaSub,
                            'importe'         => $lineaSub,
                            'descuento'       => 0,
                            'descuentos'      => 0,
                            'isv'             => $lineaIsv,
                            'total_linea'     => round($lineaSub + $lineaIsv, 2),
                            'total'           => round($lineaSub + $lineaIsv, 2),
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ], $colsDetalle);

                        DB::table($tablaDetalle)->insert($fila);
                    }

                    $facturaGeneradaId = $facturaId;
                }

                return $facturaGeneradaId;
            });

            session()->forget('carrito');

            return response()->json([
                'ok'           => true,
                'mensaje'      => 'Compra procesada exitosamente.',
                'redirect_url' => route('factura.sar', $ultimaFacturaId),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'mensaje' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'mensaje' => 'Error al procesar el pedido: ' . $e->getMessage()], 500);
        }
    }
}