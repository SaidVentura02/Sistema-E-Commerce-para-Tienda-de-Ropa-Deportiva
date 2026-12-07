<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
     public function up(): void
    {
        //cuentas bancarias simuladas
        Schema::create('cuentas_bancarias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('banco', 100);
            $table->string('numero_cuenta', 30)->unique();
            $table->char('moneda', 3)->default('HNL');
            $table->decimal('saldo', 14, 2)->default(0);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        //referencias bancarias simuladas
        Schema::create('transferencias_bancarias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_bancaria_id')->constrained('cuentas_bancarias')->restrictOnDelete();
            $table->foreignId('compra_id')->nullable()->constrained('compras')->restrictOnDelete();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->restrictOnDelete();
            $table->string('referencia', 100)->unique();
            $table->string('naturaleza', 10);
            $table->decimal('monto', 14, 2);
            $table->timestamp('fecha_transferencia');
            $table->string('estado', 20)->default('DISPONIBLE');
            $table->string('concepto', 200)->nullable();
            $table->timestamps();

            $table->index(['cuenta_bancaria_id', 'estado'], 'idx_transferencias_cuenta_estado');
        });

        //historial de ingresos y egresos
        Schema::create('movimientos_financieros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_bancaria_id')->constrained('cuentas_bancarias')->restrictOnDelete();
            $table->foreignId('transferencia_bancaria_id')->nullable()->unique()->constrained('transferencias_bancarias')->restrictOnDelete();
            $table->foreignId('compra_id')->nullable()->unique()->constrained('compras')->restrictOnDelete();
            $table->foreignId('pago_id')->nullable()->unique()->constrained('pagos')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->string('naturaleza', 10);
            $table->decimal('monto', 14, 2);
            $table->decimal('saldo_anterior', 14, 2);
            $table->decimal('saldo_posterior', 14, 2);
            $table->string('referencia', 100)->unique();
            $table->string('concepto', 200);
            $table->timestamp('fecha_movimiento');
            $table->timestamps();

            $table->index(['cuenta_bancaria_id', 'fecha_movimiento'], 'idx_finanzas_cuenta_fecha');
            $table->index(['tipo', 'fecha_movimiento'], 'idx_finanzas_tipo_fecha');
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos_financieros');
        Schema::dropIfExists('transferencias_bancarias');
        Schema::dropIfExists('cuentas_bancarias');
    }
};
