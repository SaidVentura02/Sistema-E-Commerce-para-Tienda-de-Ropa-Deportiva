<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\CuentaBancaria;
use App\Models\TransferenciaBancaria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenciaBancariaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
     public function run(): void
    {
        $importes = [
            500, 750, 1000, 1250, 1500, 1750, 2000, 2500, 3000, 3500,
            4000, 4500, 5000, 5500, 6000, 6500, 7000, 7500, 8000, 8500,
            9000, 9500, 10000, 11000, 12000, 13000, 14000, 15000, 16000, 17500,
            18000, 20000, 22500, 25000, 27500, 30000, 35000, 40000, 45000, 50000
        ];

        DB::transaction(function () use ($importes) {
            $cuenta = CuentaBancaria::where('numero_cuenta', 'SIM-SC-000001')->lockForUpdate()->firstOrFail();

            foreach ($importes as $indice => $importe) {
                TransferenciaBancaria::firstOrCreate(
                    ['referencia' => 'TR-SC-' . str_pad((string) ($indice + 1), 6, '0', STR_PAD_LEFT)],
                    [
                        'cuenta_bancaria_id' => $cuenta->id,
                        'naturaleza' => TransferenciaBancaria::INGRESO,
                        'monto' => number_format($importe, 2, '.', ''),
                        'fecha_transferencia' => now(),
                        'estado' => TransferenciaBancaria::DISPONIBLE,
                        'concepto' => 'Referencia de demostración para clientes'
                    ]
                );
            }
        }, 3);

        $this->command->info('40 referencias bancarias registradas.');
    }
}
