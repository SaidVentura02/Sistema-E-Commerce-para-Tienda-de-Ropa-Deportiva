<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\MetodoPago;
use App\Models\TransferenciaBancaria;
use App\Models\CuentaBancaria;
use App\Models\MovimientoFinanciero;
use App\Models\User;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinancieroService
{
    private const MAX_IMPORTE = 99999999999999;

    //registro del capital inicial
    public function registrarApertura(int $cuenta_id, string $monto, int $user_id, string $referencia): MovimientoFinanciero
    {
        return DB::transaction(function () use ($cuenta_id, $monto, $user_id, $referencia) {
            $cuenta = $this->bloquearCuenta($cuenta_id);
            $movimientoExistente = MovimientoFinanciero::where('cuenta_bancaria_id', $cuenta_id)->lockForUpdate()->first(['id']);

            if ($movimientoExistente || $this->aCentavos($cuenta->saldo) !== 0) {
                $this->error('cuenta_bancaria_id', 'La cuenta ya tiene una apertura o movimientos financieros registrados.');
            }

            return $this->registrarMovimiento($cuenta, MovimientoFinanciero::APERTURA, MovimientoFinanciero::INGRESO, $monto, $user_id, $referencia, 'Apertura financiera de Sport Center');
        }, 3);
    }

    //registro de gastos operativos
    public function registrarGasto(int $cuenta_id, string $monto, int $user_id, string $referencia, string $concepto): MovimientoFinanciero
    {
        return DB::transaction(function () use ($cuenta_id, $monto, $user_id, $referencia, $concepto) {
            $cuenta = $this->bloquearCuenta($cuenta_id);
            $this->validarApertura($cuenta->id);

            return $this->registrarMovimiento($cuenta, MovimientoFinanciero::GASTO, MovimientoFinanciero::EGRESO, $monto, $user_id, $referencia, $concepto);
        }, 3);
    }

    //consulta del saldo
    public function saldoDisponible(int $cuenta_id): string
    {
        return CuentaBancaria::findOrFail($cuenta_id)->saldo;
    }

    //resumen financiero de la cuenta
    public function resumenCuenta(int $cuenta_id): array
    {
        return DB::transaction(function () use ($cuenta_id) {
            $cuenta = CuentaBancaria::lockForUpdate()->findOrFail($cuenta_id);
            $movimientos = MovimientoFinanciero::where('cuenta_bancaria_id', $cuenta_id)->lockForUpdate()->get();

            return [
                'cuenta_id' => $cuenta->id,
                'cuenta' => $cuenta->nombre,
                'banco' => $cuenta->banco,
                'moneda' => $cuenta->moneda,
                'activa' => $cuenta->activa,
                'capital_inicial' => $this->sumarMovimientos($movimientos->where('tipo', MovimientoFinanciero::APERTURA)),
                'ingresos_ventas' => $this->sumarMovimientos($movimientos->where('tipo', MovimientoFinanciero::VENTA)),
                'excedentes_clientes' => $this->sumarMovimientos($movimientos->where('tipo', 'EXCEDENTE_CLIENTE')),
                'egresos_compras' => $this->sumarMovimientos($movimientos->where('tipo', MovimientoFinanciero::COMPRA)),
                'egresos_gastos' => $this->sumarMovimientos($movimientos->where('tipo', MovimientoFinanciero::GASTO)),
                'total_ingresos' => $this->sumarMovimientos($movimientos->where('naturaleza', MovimientoFinanciero::INGRESO)),
                'total_egresos' => $this->sumarMovimientos($movimientos->where('naturaleza', MovimientoFinanciero::EGRESO)),
                'saldo_disponible' => $cuenta->saldo,
                'total_movimientos' => $movimientos->count()
            ];
        }, 3);
    }

    //comprobacion de integridad financiera
    public function verificarIntegridad(int $cuenta_id): array
    {
        return DB::transaction(function () use ($cuenta_id) {
            $cuenta = CuentaBancaria::lockForUpdate()->findOrFail($cuenta_id);
            $movimientos = MovimientoFinanciero::where('cuenta_bancaria_id', $cuenta_id)->lockForUpdate()->get();

            $ingresos = 0;
            $egresos = 0;
            $aperturas = 0;
            $errores = [];

            $naturalezas = [
                MovimientoFinanciero::APERTURA => MovimientoFinanciero::INGRESO,
                MovimientoFinanciero::VENTA => MovimientoFinanciero::INGRESO,
                MovimientoFinanciero::COMPRA => MovimientoFinanciero::EGRESO,
                MovimientoFinanciero::GASTO => MovimientoFinanciero::EGRESO,
                'EXCEDENTE_CLIENTE' => MovimientoFinanciero::INGRESO
            ];

            foreach ($movimientos as $movimiento) {
                $monto = $this->aCentavos($movimiento->monto);
                $anterior = $this->aCentavos($movimiento->saldo_anterior);
                $posterior = $this->aCentavos($movimiento->saldo_posterior);

                if ($monto <= 0 || $anterior < 0 || $posterior < 0) {
                    $errores[] = "El movimiento #{$movimiento->id} contiene importes inválidos.";
                }

                if (($naturalezas[$movimiento->tipo] ?? null) !== $movimiento->naturaleza) {
                    $errores[] = "El movimiento #{$movimiento->id} tiene una naturaleza incorrecta.";
                }

                if ($movimiento->esIngreso()) {
                    $ingresos += $monto;
                    $esperado = $anterior + $monto;
                } elseif ($movimiento->esEgreso()) {
                    $egresos += $monto;
                    $esperado = $anterior - $monto;
                } else {
                    $esperado = $anterior;
                    $errores[] = "El movimiento #{$movimiento->id} tiene una naturaleza desconocida.";
                }

                if ($esperado !== $posterior) {
                    $errores[] = "El movimiento #{$movimiento->id} tiene un saldo posterior incorrecto.";
                }

                if ($movimiento->tipo === MovimientoFinanciero::APERTURA) {
                    $aperturas++;

                    if ($anterior !== 0) {
                        $errores[] = 'La apertura financiera debe comenzar con saldo cero.';
                    }
                }
            }

            $saldoCalculado = $ingresos - $egresos;
            $saldoRegistrado = $this->aCentavos($cuenta->saldo);

            if ($saldoCalculado !== $saldoRegistrado) {
                $errores[] = 'El saldo registrado no coincide con los ingresos y egresos.';
            }

            if ($movimientos->isNotEmpty() && $aperturas !== 1) {
                $errores[] = 'La cuenta debe tener exactamente un movimiento de apertura.';
            }

            if ($saldoRegistrado < 0) {
                $errores[] = 'La cuenta presenta un saldo negativo.';
            }

            return [
                'integro' => empty($errores),
                'saldo_registrado' => $cuenta->saldo,
                'saldo_calculado' => $this->aDecimal($saldoCalculado),
                'diferencia' => $this->aDecimal($saldoRegistrado - $saldoCalculado),
                'total_ingresos' => $this->aDecimal($ingresos),
                'total_egresos' => $this->aDecimal($egresos),
                'total_movimientos' => $movimientos->count(),
                'aperturas' => $aperturas,
                'errores' => $errores
            ];
        }, 3);
    }

        //generacion de transferencias simuladas para compras
    public function generarTransferenciaCompra(int $compra_id, int $cuenta_id): TransferenciaBancaria
    {
        return DB::transaction(function () use ($compra_id, $cuenta_id) {
            $compra = Compra::lockForUpdate()->findOrFail($compra_id);
            $cuenta = $this->bloquearCuenta($cuenta_id);
            $this->validarCompraPendiente($compra);
            $this->validarApertura($cuenta->id);

            if ($this->aCentavos($cuenta->saldo) < $this->validarMonto($compra->total)) {
                $this->error('monto', 'Fondos insuficientes para pagar la compra.');
            }

            $existente = TransferenciaBancaria::where('compra_id', $compra->id)->where('cuenta_bancaria_id', $cuenta->id)->where('naturaleza', TransferenciaBancaria::EGRESO)->where('estado', TransferenciaBancaria::DISPONIBLE)->where('monto', $compra->total)->lockForUpdate()->first();

            if ($existente) return $existente;

            return TransferenciaBancaria::create([
                'cuenta_bancaria_id' => $cuenta->id,
                'compra_id' => $compra->id,
                'referencia' => 'SIM-TR-' . strtoupper(Str::random(20)),
                'naturaleza' => TransferenciaBancaria::EGRESO,
                'monto' => $compra->total,
                'fecha_transferencia' => now(),
                'estado' => TransferenciaBancaria::DISPONIBLE,
                'concepto' => 'Transferencia bancaria para compra #' . $compra->id
            ]);
        }, 3);
    }

    //pago completo de compras a proveedores
    public function pagarCompra(int $compra_id, int $cuenta_id, int $metodo_pago_id, int $user_id, ?string $referencia = null, ?string $tarjeta = null): Compra
    {
        return DB::transaction(function () use ($compra_id, $cuenta_id, $metodo_pago_id, $user_id, $referencia, $tarjeta) {
            $compra = Compra::lockForUpdate()->findOrFail($compra_id);
            $cuenta = $this->bloquearCuenta($cuenta_id);
            $this->validarCompraPendiente($compra);
            $this->validarApertura($cuenta->id);

            $metodo = MetodoPago::activos()->permitidos()->findOrFail($metodo_pago_id);
            $transferencia = null;

            if ($metodo->esTransferencia()) {
                $transferencia = $this->validarTransferenciaCompra($compra, $cuenta, $referencia);
                $referencia = $transferencia->referencia;
            } elseif ($metodo->esTarjeta()) {
                $this->validarTarjetaSimulada($tarjeta);
                $referencia = 'SIM-TC-' . strtoupper(Str::random(20));
            } else {
                $this->error('metodo_pago_id', 'Método de pago no permitido.');
            }

            $movimiento = $this->registrarMovimiento(
                $cuenta, MovimientoFinanciero::COMPRA, MovimientoFinanciero::EGRESO,
                $compra->total, $user_id, $referencia,
                'Pago de compra #' . $compra->id . ' - Factura ' . $compra->numero_factura_proveedor
            );

            $movimiento->update([
                'compra_id' => $compra->id,
                'transferencia_bancaria_id' => $transferencia?->id
            ]);

            if ($transferencia) {
                $transferencia->update(['estado' => TransferenciaBancaria::CONSUMIDA]);
            }

            //cancelar otras referencias pendientes de la misma compra
            TransferenciaBancaria::where('compra_id', $compra->id)->where('estado', TransferenciaBancaria::DISPONIBLE)->update(['estado' => TransferenciaBancaria::ANULADA]);

            $compra->update([
                'metodo_pago_id' => $metodo->id,
                'estado_pago' => Compra::PAGO_APROBADO,
                'referencia_pago' => $referencia,
                'fecha_pago' => now()
            ]);

            return $compra->refresh()->load(['metodoPago', 'movimientoFinanciero']);
        }, 3);
    }

    //validacion del estado de la compra
    private function validarCompraPendiente(Compra $compra): void
    {
        if (!$compra->esEditable() || $compra->historica || $compra->estado_pago !== Compra::PAGO_PENDIENTE) {
            $this->error('compra_id', 'Esta compra no se encuentra disponible para pago.');
        }

        if (!$compra->proveedor()->where('activo', true)->exists()) {
            $this->error('proveedor_id', 'El proveedor se encuentra inactivo.');
        }

        if (!$compra->tienda()->where('activa', true)->exists()) {
            $this->error('tienda_id', 'La sucursal se encuentra inactiva.');
        }

        if (!$compra->detalles()->exists()) {
            $this->error('detalles', 'La compra no contiene mercancía.');
        }

        $this->validarMonto($compra->total);
    }

    //validacion de referencias bancarias simuladas
    private function validarTransferenciaCompra(Compra $compra, CuentaBancaria $cuenta, ?string $referencia): TransferenciaBancaria
    {
        $referencia = strtoupper(trim($referencia ?? ''));

        if ($referencia === '') {
            $this->error('referencia', 'Debes ingresar una referencia bancaria.');
        }

        $transferencia = TransferenciaBancaria::where('referencia', $referencia)->lockForUpdate()->first();

        if (!$transferencia) {
            $this->error('referencia', 'La referencia bancaria no existe.');
        }

        if (!$transferencia->estaDisponible()) {
            $this->error('referencia', 'La referencia bancaria ya fue utilizada o anulada.');
        }

        if (!$transferencia->esEgreso() || (int) $transferencia->cuenta_bancaria_id !== (int) $cuenta->id || (int) $transferencia->compra_id !== (int) $compra->id || $transferencia->pedido_id !== null) {
            $this->error('referencia', 'La referencia no corresponde a esta operación.');
        }

        if ($this->aCentavos($transferencia->monto) !== $this->aCentavos($compra->total)) {
            $this->error('referencia', 'El monto de la transferencia no coincide con el total de la compra.');
        }

        return $transferencia;
    }

    //tarjetas exclusivamente simuladas
    private function validarTarjetaSimulada(?string $tarjeta): void
    {
        $tarjeta = strtoupper(trim($tarjeta ?? ''));

        if (!in_array($tarjeta, ['SIM-VISA', 'SIM-MASTERCARD', 'SIM-AMEX'], true)) {
            $this->error('tarjeta', 'Selecciona una tarjeta bancaria válida.');
        }
    }


    //bloqueo y validacion de la cuenta
    private function bloquearCuenta(int $cuenta_id): CuentaBancaria
    {
        $cuenta = CuentaBancaria::lockForUpdate()->findOrFail($cuenta_id);

        if (!$cuenta->activa) {
            $this->error('cuenta_bancaria_id', 'La cuenta bancaria se encuentra inactiva.');
        }

        if ($cuenta->moneda !== 'HNL') {
            $this->error('cuenta_bancaria_id', 'La cuenta bancaria debe operar en lempiras.');
        }

        return $cuenta;
    }

    private function validarApertura(int $cuenta_id): void
    {
        $apertura = MovimientoFinanciero::where('cuenta_bancaria_id', $cuenta_id)->where('tipo', MovimientoFinanciero::APERTURA)->lockForUpdate()->first(['id']);

        if (!$apertura) {
            $this->error('cuenta_bancaria_id', 'La cuenta todavía no tiene una apertura financiera registrada.');
        }
    }

    //registro centralizado de movimientos
    private function registrarMovimiento(CuentaBancaria $cuenta, string $tipo, string $naturaleza, string $monto, int $user_id, string $referencia, string $concepto): MovimientoFinanciero
    {
        $referencia = strtoupper(trim($referencia));
        $concepto = trim($concepto);
        $montoCentavos = $this->validarMonto($monto);

        $naturalezas = [
            MovimientoFinanciero::APERTURA => MovimientoFinanciero::INGRESO,
            MovimientoFinanciero::VENTA => MovimientoFinanciero::INGRESO,
            MovimientoFinanciero::COMPRA => MovimientoFinanciero::EGRESO,
            MovimientoFinanciero::GASTO => MovimientoFinanciero::EGRESO,
            'EXCEDENTE_CLIENTE' => MovimientoFinanciero::INGRESO
        ];

        if (($naturalezas[$tipo] ?? null) !== $naturaleza) {
            $this->error('naturaleza', 'El tipo y la naturaleza del movimiento no son compatibles.');
        }

        if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{0,99}$/D', $referencia)) {
            $this->error('referencia', 'La referencia debe contener entre 1 y 100 caracteres alfanuméricos, guiones o guiones bajos.');
        }

        if ($concepto === '' || mb_strlen($concepto) > 200) {
            $this->error('concepto', 'El concepto debe contener entre 1 y 200 caracteres.');
        }

        if (!User::whereKey($user_id)->exists()) {
            $this->error('user_id', 'El usuario responsable del movimiento no existe.');
        }

        if (MovimientoFinanciero::where('referencia', $referencia)->lockForUpdate()->first(['id'])) {
            $this->error('referencia', 'La referencia financiera ya fue utilizada.');
        }

        $saldoAnterior = $this->aCentavos($cuenta->saldo);

        if ($saldoAnterior < 0) {
            $this->error('saldo', 'La cuenta presenta inconsistencias en su saldo.');
        }

        $saldoPosterior = $naturaleza === MovimientoFinanciero::INGRESO ? $saldoAnterior + $montoCentavos : $saldoAnterior - $montoCentavos;

        if ($saldoPosterior < 0) {
            $this->error('monto', 'Fondos insuficientes para realizar esta operación.');
        }

        if ($saldoPosterior > self::MAX_IMPORTE) {
            $this->error('monto', 'El saldo supera el límite permitido.');
        }

        //actualizacion protegida del saldo
        $cuenta->saldo = $this->aDecimal($saldoPosterior);
        $cuenta->save();

        return MovimientoFinanciero::create([
            'cuenta_bancaria_id' => $cuenta->id,
            'user_id' => $user_id,
            'tipo' => $tipo,
            'naturaleza' => $naturaleza,
            'monto' => $this->aDecimal($montoCentavos),
            'saldo_anterior' => $this->aDecimal($saldoAnterior),
            'saldo_posterior' => $this->aDecimal($saldoPosterior),
            'referencia' => $referencia,
            'concepto' => $concepto,
            'fecha_movimiento' => now()
        ]);
    }

    //validaciones y conversiones monetarias
    private function validarMonto(string $monto): int
    {
        $monto = trim($monto);

        if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/D', $monto)) {
            $this->error('monto', 'Ingresa un monto válido con un máximo de dos decimales.');
        }

        $centavos = $this->aCentavos($monto);

        if ($centavos <= 0 || $centavos > self::MAX_IMPORTE) {
            $this->error('monto', 'El monto debe ser mayor que cero y estar dentro del límite permitido.');
        }

        return $centavos;
    }

    private function aCentavos(string $valor): int
    {
        $negativo = str_starts_with($valor, '-');
        $partes = explode('.', ltrim($valor, '-'), 2);
        $entero = (int) $partes[0];
        $decimal = (int) str_pad($partes[1] ?? '', 2, '0');
        $centavos = ($entero * 100) + $decimal;

        return $negativo ? -$centavos : $centavos;
    }

    private function aDecimal(int $centavos): string
    {
        $signo = $centavos < 0 ? '-' : '';
        $centavos = abs($centavos);

        return $signo . intdiv($centavos, 100) . '.' . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function sumarMovimientos($movimientos): string
    {
        $total = 0;

        foreach ($movimientos as $movimiento) {
            $total += $this->aCentavos($movimiento->monto);
        }

        return $this->aDecimal($total);
    }

    private function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    //generar referencia bancaria para una venta
    public function verificarTransferenciaVenta(string $referencia, string $monto, int $user_id, bool $bloquear = false): TransferenciaBancaria
    {
        $this->validarMonto($monto);

        $consulta = TransferenciaBancaria::where('referencia', strtoupper(trim($referencia)));

        if ($bloquear) $consulta->lockForUpdate();

        $transferencia = $consulta->first();

        if (!$transferencia || !$transferencia->estaDisponible() || !$transferencia->esIngreso() || $transferencia->compra_id !== null || $transferencia->pedido_id !== null) {
            $this->error('transferencia_referencia', 'La referencia bancaria no es válida o ya fue utilizada.');
        }

        $cuenta = CuentaBancaria::where('numero_cuenta', 'SIM-SC-000001')->where('activa', true)->firstOrFail();

        if ((int) $transferencia->cuenta_bancaria_id !== (int) $cuenta->id) {
            $this->error('transferencia_referencia', 'La referencia no corresponde a nuestra cuenta bancaria.');
        }

        if (!in_array($transferencia->concepto, ['Referencia de demostración para clientes', 'Transferencia de cliente #' . $user_id], true)) {
            $this->error('transferencia_referencia', 'La referencia no está disponible para este cliente.');
        }

        if ($this->aCentavos($transferencia->monto) < $this->aCentavos($monto)) {
            $this->error('transferencia_referencia', 'El importe de la transferencia es insuficiente.');
        }

        return $transferencia;
    }

    public function referenciasDisponibles()
    {
        return TransferenciaBancaria::where('naturaleza', TransferenciaBancaria::INGRESO)->where('concepto', 'Referencia de demostración para clientes')->orderBy('id')->get();
    }

    //registrar ingreso por venta
    public function registrarVenta(int $pedido_id, int $pago_id, int $user_id, string $monto, string $referencia, bool $esTransferencia): MovimientoFinanciero
    {
        return DB::transaction(function () use ($pedido_id, $pago_id, $user_id, $monto, $referencia, $esTransferencia) {
            $cuenta = CuentaBancaria::where('numero_cuenta', 'SIM-SC-000001')->firstOrFail();
            $cuenta = $this->bloquearCuenta($cuenta->id);
            $this->validarApertura($cuenta->id);

            if (MovimientoFinanciero::where('pago_id', $pago_id)->exists()) {
                $this->error('pago', 'Este pago ya fue registrado.');
            }

            $transferencia = $esTransferencia ? $this->verificarTransferenciaVenta($referencia, $monto, $user_id, true) : null;

            $movimiento = $this->registrarMovimiento($cuenta, MovimientoFinanciero::VENTA, MovimientoFinanciero::INGRESO, $monto, $user_id, $referencia, 'Cobro del pedido #' . $pedido_id);

            $movimiento->update([
                'pago_id' => $pago_id,
                'transferencia_bancaria_id' => $transferencia?->id
            ]);

            if ($transferencia) {
                $excedente = $this->aCentavos($transferencia->monto) - $this->aCentavos($monto);

                if ($excedente > 0) {
                    $this->registrarMovimiento($cuenta, 'EXCEDENTE_CLIENTE', MovimientoFinanciero::INGRESO, $this->aDecimal($excedente), $user_id, 'EXC-' . $referencia, 'Excedente pendiente de devolución del pedido #' . $pedido_id);
                }

                $transferencia->update(['pedido_id' => $pedido_id, 'estado' => TransferenciaBancaria::CONSUMIDA]);
            }

            return $movimiento;
        }, 3);
    }

}