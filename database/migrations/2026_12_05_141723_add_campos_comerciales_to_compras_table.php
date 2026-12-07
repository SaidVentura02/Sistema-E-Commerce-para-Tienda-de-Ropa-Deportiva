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
        Schema::table('compras', function (Blueprint $table) {
            //importes comerciales
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('impuesto', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);

            //informacion del pago
            $table->foreignId('metodo_pago_id')->nullable()->constrained('metodos_pago')->restrictOnDelete();
            $table->string('estado_pago', 20)->default('PENDIENTE');
            $table->string('referencia_pago', 100)->nullable()->unique();
            $table->timestamp('fecha_pago')->nullable();

            //recepcion de mercancia
            $table->timestamp('fecha_recepcion')->nullable();
            $table->foreignId('recibido_por')->nullable()->constrained('users')->restrictOnDelete();

            //informacion adicional
            $table->boolean('historica')->default(false);
            $table->text('observaciones')->nullable();

            $table->index(['tienda_id', 'estado']);
            $table->index(['estado_pago', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropForeign(['metodo_pago_id']);
            $table->dropForeign(['recibido_por']);
            $table->dropUnique(['referencia_pago']);
            $table->dropIndex(['tienda_id', 'estado']);
            $table->dropIndex(['estado_pago', 'estado']);
            $table->dropColumn(['subtotal', 'descuento', 'impuesto', 'total', 'metodo_pago_id', 'estado_pago', 'referencia_pago', 'fecha_pago', 'fecha_recepcion', 'recibido_por', 'historica', 'observaciones']);
        });
    }
};
