<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\CuentaBancaria;
use App\Models\MovimientoFinanciero;
use App\Models\User;
use App\Services\FinancieroService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CuentaBancariaSeeder extends Seeder
{
    private const NUMERO_CUENTA = 'SIM-SC-000001';
    private const CAPITAL_INICIAL = '2300000.00';
    private const REFERENCIA_APERTURA = 'APERTURA-SC-000001';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $admin_id = User::whereKey(30001)->value('id');

            if (!$admin_id) {
                throw new RuntimeException('No se encontró el administrador responsable de la apertura financiera.');
            }

            //creacion de la cuenta bancaria simulada
            $cuenta = CuentaBancaria::firstOrCreate(
                ['numero_cuenta' => self::NUMERO_CUENTA],
                ['nombre' => 'Cuenta principal Sport Center', 'banco' => 'Banco Comercial', 'moneda' => 'HNL', 'activa' => true]
            );

            $cuenta = CuentaBancaria::lockForUpdate()->findOrFail($cuenta->id);

            //proteccion contra aperturas duplicadas
            $apertura = MovimientoFinanciero::where('cuenta_bancaria_id', $cuenta->id)->where('tipo', MovimientoFinanciero::APERTURA)->lockForUpdate()->first();

            if ($apertura) {
                $this->command->info('La cuenta principal ya tiene una apertura financiera. No se modificó su saldo.');
                return;
            }

            //registro del capital inicial mediante el servicio financiero
            $movimiento = app(FinancieroService::class)->registrarApertura($cuenta->id, self::CAPITAL_INICIAL, $admin_id, self::REFERENCIA_APERTURA);

            $this->command->info('Cuenta bancaria principal registrada correctamente.');
            $this->command->info('Capital inicial: L ' . number_format((float) $movimiento->monto, 2));
            $this->command->info('Referencia: ' . $movimiento->referencia);
        }, 3);
    }
}
