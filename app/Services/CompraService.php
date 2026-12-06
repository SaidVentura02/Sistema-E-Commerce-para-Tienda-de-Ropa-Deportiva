<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Tienda;
use App\Models\Inventario;
use App\Models\VarianteProducto;
use App\Models\MovimientoInventario;
use App\Models\MovimientoFinanciero;
use App\Models\TransferenciaBancaria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompraService
{
    private const MAX_IMPORTE = 99999999999999;

    public function registrar(array $datos, int $user_id): Compra
    {
        return DB::transaction(function () use ($datos, $user_id) {
            $datos = $this->validarDatos($datos);
            $this->validarEntidades($datos);
            $this->validarMercancia($datos['proveedor_id'], $datos['detalles']);

            $resultado = $this->calcularImportes($datos['detalles'], $datos['fecha_compra']);

            $compra = Compra::create([
                'proveedor_id' => $datos['proveedor_id'],
                'tienda_id' => $datos['tienda_id'],
                'user_id' => $user_id,
                'numero_factura_proveedor' => $datos['numero_factura_proveedor'],
                'fecha_compra' => $datos['fecha_compra'],
                'estado' => Compra::BORRADOR,
                'estado_pago' => Compra::PAGO_PENDIENTE,
                'historica' => false,
                'observaciones' => $datos['observaciones'] ?? null,
                ...$resultado['importes']
            ]);

            $compra->detalles()->createMany($resultado['detalles']);

            return $this->cargarCompra($compra);
        }, 3);
    }

    public function actualizar(int $compra_id, array $datos): Compra
    {
        return DB::transaction(function () use ($compra_id, $datos) {
            $compra = Compra::whereKey($compra_id)->lockForUpdate()->firstOrFail();
            $this->validarEditable($compra);

            $datos = $this->validarDatos($datos, $compra->id);
            $this->validarEntidades($datos);
            $this->validarMercancia($datos['proveedor_id'], $datos['detalles']);

            TransferenciaBancaria::where('compra_id', $compra_id)->where('estado', TransferenciaBancaria::DISPONIBLE)->update(['estado' => TransferenciaBancaria::ANULADA]);
            $resultado = $this->calcularImportes($datos['detalles'], $datos['fecha_compra']);

            $compra->update([
                'proveedor_id' => $datos['proveedor_id'],
                'tienda_id' => $datos['tienda_id'],
                'numero_factura_proveedor' => $datos['numero_factura_proveedor'],
                'fecha_compra' => $datos['fecha_compra'],
                'observaciones' => $datos['observaciones'] ?? null,
                ...$resultado['importes']
            ]);

            $compra->detalles()->delete();
            $compra->detalles()->createMany($resultado['detalles']);

            return $this->cargarCompra($compra);
        }, 3);
    }

    public function anular(int $compra_id, string $motivo): Compra
    {
        return DB::transaction(function () use ($compra_id, $motivo) {
            $compra = Compra::whereKey($compra_id)->lockForUpdate()->firstOrFail();
            $this->validarEditable($compra);

            $datos = Validator::make(['motivo' => trim($motivo)], [
                'motivo' => 'required|string|max:1000'
            ], [
                'motivo.required' => 'Debes indicar el motivo de anulación.',
                'motivo.max' => 'El motivo no puede superar los 1000 caracteres.'
            ])->validate();

            TransferenciaBancaria::where('compra_id', $compra_id)->where('estado', TransferenciaBancaria::DISPONIBLE)->update(['estado' => TransferenciaBancaria::ANULADA]);
            $observaciones = trim(($compra->observaciones ?? '') . "\nMotivo de anulación: " . $datos['motivo']);

            $compra->update([
                'estado' => Compra::ANULADA,
                'observaciones' => $observaciones
            ]);

            return $this->cargarCompra($compra);
        }, 3);
    }

    private function validarDatos(array $datos, ?int $compra_id = null): array
    {
        if (isset($datos['numero_factura_proveedor']) && is_string($datos['numero_factura_proveedor'])) {
            $datos['numero_factura_proveedor'] = trim($datos['numero_factura_proveedor']);
        }

        $factura = Rule::unique('compras', 'numero_factura_proveedor')->where('proveedor_id', $datos['proveedor_id'] ?? 0);

        if ($compra_id !== null) {
            $factura->ignore($compra_id);
        }

        return Validator::make($datos, [
            'proveedor_id' => 'required|integer|exists:proveedores,id',
            'tienda_id' => 'required|integer|exists:tiendas,id',
            'numero_factura_proveedor' => ['required', 'string', 'max:25', $factura],
            'fecha_compra' => 'required|date_format:Y-m-d|before_or_equal:today',
            'observaciones' => 'nullable|string|max:2000',
            'detalles' => 'required|array|min:1|max:500',
            'detalles.*.variante_id' => 'required|integer|distinct|exists:variantes_productos,id',
            'detalles.*.cantidad' => 'required|integer|min:1|max:1000000',
            'detalles.*.costo_unitario' => 'required|numeric|decimal:0,2|min:0.01|max:99999999.99',
            'detalles.*.descuento' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99',
            'detalles.*.tasa_impuesto_id' => 'present|nullable|integer|exists:tasas_impuesto,id'
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'numeric' => 'El campo :attribute debe ser numérico.',
            'string' => 'El campo :attribute debe ser texto.',
            'array' => 'El campo :attribute debe contener una lista válida.',
            'exists' => 'El valor seleccionado en :attribute no existe.',
            'decimal' => 'El campo :attribute admite hasta dos decimales.',
            'min' => 'El campo :attribute debe respetar el mínimo de :min.',
            'max' => 'El campo :attribute no puede superar :max.',
            'present' => 'Debes indicar el tratamiento de impuesto.',
            'numero_factura_proveedor.unique' => 'Ya existe una compra con esta factura del proveedor.',
            'numero_factura_proveedor.max' => 'El número de factura no puede superar los 25 caracteres.',
            'fecha_compra.date_format' => 'La fecha de compra debe tener el formato AAAA-MM-DD.',
            'fecha_compra.before_or_equal' => 'La fecha de compra no puede ser futura.',
            'detalles.min' => 'Debes agregar al menos una variante.',
            'detalles.max' => 'No puedes registrar más de 500 variantes en una compra.',
            'detalles.*.variante_id.distinct' => 'No puedes repetir una variante dentro de la misma compra.'
        ], [
            'proveedor_id' => 'proveedor',
            'tienda_id' => 'sucursal',
            'numero_factura_proveedor' => 'número de factura',
            'fecha_compra' => 'fecha de compra',
            'detalles' => 'mercancía',
            'detalles.*.variante_id' => 'variante',
            'detalles.*.cantidad' => 'cantidad',
            'detalles.*.costo_unitario' => 'costo unitario',
            'detalles.*.descuento' => 'descuento',
            'detalles.*.tasa_impuesto_id' => 'tasa de impuesto'
        ])->validate();
    }

    private function validarEntidades(array $datos): void
    {
        $proveedor = Proveedor::whereKey($datos['proveedor_id'])->lockForUpdate()->firstOrFail();
        $tienda = Tienda::whereKey($datos['tienda_id'])->lockForUpdate()->firstOrFail();

        if (!$proveedor->activo) {
            throw ValidationException::withMessages(['proveedor_id' => 'El proveedor seleccionado está inactivo.']);
        }

        if (!$tienda->activa) {
            throw ValidationException::withMessages(['tienda_id' => 'La sucursal seleccionada está inactiva.']);
        }
    }

    private function validarMercancia(int $proveedor_id, array $detalles): void
    {
        $ids = collect($detalles)->pluck('variante_id');

        $variantes = DB::table('variantes_productos as v')
            ->join('productos as p', 'p.id', '=', 'v.producto_id')
            ->whereIn('v.id', $ids)
            ->select('v.id', 'v.producto_id', 'v.activo', 'v.sku', 'p.nombre', 'p.marca_id')
            ->get()->keyBy('id');

        $productos = DB::table('proveedores_productos')
            ->where('proveedor_id', $proveedor_id)->where('activo', true)
            ->pluck('producto_id')->flip();

        $marcas = DB::table('proveedores_marcas')
            ->where('proveedor_id', $proveedor_id)
            ->pluck('marca_id')->flip();

        foreach ($detalles as $indice => $detalle) {
            $variante = $variantes->get($detalle['variante_id']);
            $campo = "detalles.$indice.variante_id";

            if (!$variante || !$variante->activo) {
                throw ValidationException::withMessages([$campo => 'La variante seleccionada no está disponible para compras.']);
            }

            if (!$productos->has($variante->producto_id)) {
                throw ValidationException::withMessages([$campo => "El proveedor no comercializa el producto {$variante->nombre}."]);
            }

            if (!$marcas->has($variante->marca_id)) {
                throw ValidationException::withMessages([$campo => "La marca del producto {$variante->nombre} no está asociada al proveedor."]);
            }
        }
    }

    private function calcularImportes(array $detalles, string $fecha): array
    {
        $subtotal = 0;
        $descuento = 0;
        $impuesto = 0;
        $total = 0;
        $lineas = [];

        $tasas = DB::table('tasas_impuesto')
            ->whereDate('vigente_desde', '<=', $fecha)
            ->where(function ($q) use ($fecha) {
                $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $fecha);
            })->get()->keyBy('id');

        foreach ($detalles as $indice => $detalle) {
            $cantidad = (int) $detalle['cantidad'];
            $costo = $this->aCentavos($detalle['costo_unitario']);
            $rebaja = $this->aCentavos($detalle['descuento'] ?? 0);
            $bruto = $cantidad * $costo;
            $campo = "detalles.$indice";

            if ($bruto > self::MAX_IMPORTE) {
                throw ValidationException::withMessages(["$campo.cantidad" => 'El importe de la línea supera el máximo permitido.']);
            }

            if ($rebaja > $bruto) {
                throw ValidationException::withMessages(["$campo.descuento" => 'El descuento no puede superar el subtotal de la mercancía.']);
            }

            $tasa = 0;

            if ($detalle['tasa_impuesto_id'] !== null) {
                $registro = $tasas->get($detalle['tasa_impuesto_id']);

                if (!$registro) {
                    throw ValidationException::withMessages(["$campo.tasa_impuesto_id" => 'La tasa de impuesto no está vigente en la fecha de compra.']);
                }

                $tasa = $this->aCentavos($registro->porcentaje);

                if ($tasa < 0 || $tasa > 10000) {
                    throw ValidationException::withMessages(["$campo.tasa_impuesto_id" => 'La tasa de impuesto no es válida.']);
                }
            }

            $base = $bruto - $rebaja;
            $tributo = intdiv(($base * $tasa) + 5000, 10000);
            $importe = $base + $tributo;

            $subtotal += $bruto;
            $descuento += $rebaja;
            $impuesto += $tributo;
            $total += $importe;

            if (max($subtotal, $descuento, $impuesto, $total) > self::MAX_IMPORTE) {
                throw ValidationException::withMessages(['detalles' => 'Los importes de la compra superan el máximo permitido.']);
            }

            $lineas[] = [
                'variante_id' => $detalle['variante_id'],
                'cantidad' => $cantidad,
                'costo_unitario' => $this->aDecimal($costo),
                'descuento' => $this->aDecimal($rebaja),
                'tasa_impuesto' => $this->aDecimal($tasa),
                'impuesto' => $this->aDecimal($tributo)
            ];
        }

        if ($total <= 0) {
            throw ValidationException::withMessages(['detalles' => 'El total de la compra debe ser mayor que cero.']);
        }

        return [
            'importes' => [
                'subtotal' => $this->aDecimal($subtotal),
                'descuento' => $this->aDecimal($descuento),
                'impuesto' => $this->aDecimal($impuesto),
                'total' => $this->aDecimal($total)
            ],
            'detalles' => $lineas
        ];
    }

    private function validarEditable(Compra $compra): void
    {
        if (!$compra->esEditable()) {
            throw ValidationException::withMessages(['compra' => 'La compra no puede modificarse ni anularse en su estado actual.']);
        }
    }

    private function cargarCompra(Compra $compra): Compra
    {
        return $compra->load([
            'proveedor', 'tienda', 'usuario', 'receptor', 'metodoPago',
            'detalles.variante.talla', 'detalles.variante.color'
        ]);
    }

    private function aCentavos($valor): int
    {
        $partes = explode('.', (string) $valor, 2);
        $entero = (int) $partes[0];
        $decimal = (int) str_pad($partes[1] ?? '', 2, '0', STR_PAD_RIGHT);

        return ($entero * 100) + $decimal;
    }

    private function aDecimal(int $valor): string
    {
        return intdiv($valor, 100) . '.' . str_pad((string) ($valor % 100), 2, '0', STR_PAD_LEFT);
    }

        //recepcion de mercancia y actualizacion del costo promedio
    public function recibir(int $compra_id, int $user_id): Compra
    {
        return DB::transaction(function () use ($compra_id, $user_id) {
            $compra = Compra::whereKey($compra_id)->lockForUpdate()->firstOrFail();

            if (!$compra->puedeRecibirse() || $compra->historica) {
                throw ValidationException::withMessages(['compra' => 'Esta compra no se encuentra disponible para recepción.']);
            }

            if (!$compra->tienda()->where('activa', true)->exists()) {
                throw ValidationException::withMessages(['tienda_id' => 'La sucursal receptora se encuentra inactiva.']);
            }

            $pago = MovimientoFinanciero::where('compra_id', $compra->id)->where('tipo', MovimientoFinanciero::COMPRA)->first();

            if (!$pago || $pago->monto !== $compra->total) {
                throw ValidationException::withMessages(['pago' => 'No se encontró un movimiento financiero válido para esta compra.']);
            }

            $detalles = $compra->detalles()->orderBy('variante_id')->lockForUpdate()->get();

            if ($detalles->isEmpty()) {
                throw ValidationException::withMessages(['detalles' => 'La compra no contiene mercancía.']);
            }

            $inventarioService = app(InventarioService::class);

            foreach ($detalles as $detalle) {
                VarianteProducto::whereKey($detalle->variante_id)->lockForUpdate()->firstOrFail();

                if (MovimientoInventario::where('compra_detalle_id', $detalle->id)->where('tipo', 'COMPRA')->exists()) {
                    throw ValidationException::withMessages(['detalles' => 'Una de las variantes ya fue recibida anteriormente.']);
                }

                $inventario = Inventario::where('variante_id', $detalle->variante_id)->where('tienda_id', $compra->tienda_id)->lockForUpdate()->first();

                $stockAnterior = (int) ($inventario?->stock ?? 0);
                $costoAnterior = (string) ($inventario?->costo_promedio ?? '0.0000');

                if ($stockAnterior > 0 && (float) $costoAnterior <= 0) {
                    throw ValidationException::withMessages(['inventario' => 'Existen unidades sin valoración inicial.']);
                }

                $cantidad = (int) $detalle->cantidad;
                $base = $detalle->base_imponible;

                //costo neto de adquisicion sin impuesto recuperable
                $resultado = DB::selectOne('SELECT ROUND((CAST(? AS DECIMAL(14,4)) * ? + CAST(? AS DECIMAL(14,2))) / ?, 4) AS costo', [$costoAnterior, $stockAnterior, $base, $stockAnterior + $cantidad]);

                $inventarioService->registrarEntrada(
                    $detalle->variante_id, $compra->tienda_id, $cantidad, $user_id,
                    'Recepción de mercancía - Factura ' . $compra->numero_factura_proveedor,
                    'COMPRA-' . $compra->id, $detalle->id
                );

                Inventario::where('variante_id', $detalle->variante_id)->where('tienda_id', $compra->tienda_id)->update(['costo_promedio' => $resultado->costo]);
            }

            $compra->update([
                'estado' => Compra::RECIBIDA,
                'fecha_recepcion' => now(),
                'recibido_por' => $user_id
            ]);

            return $this->cargarCompra($compra);
        }, 3);
    }

}