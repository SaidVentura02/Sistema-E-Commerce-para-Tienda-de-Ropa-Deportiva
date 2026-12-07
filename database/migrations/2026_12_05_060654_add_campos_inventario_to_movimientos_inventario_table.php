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
        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->foreignId('tienda_id')->nullable()->constrained('tiendas')->restrictOnDelete();
            $table->integer('stock_anterior')->nullable();
            $table->integer('stock_posterior')->nullable();
            $table->string('referencia', 80)->nullable()->index();
            $table->foreignId('compra_detalle_id')->nullable()->constrained('compra_detalles')->restrictOnDelete();
            $table->index(['tienda_id', 'created_at'], 'idx_movimientos_tienda_fecha');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->dropIndex('idx_movimientos_tienda_fecha');
            $table->dropIndex(['referencia']);
            $table->dropForeign(['tienda_id']);
            $table->dropForeign(['compra_detalle_id']);
            $table->dropColumn(['tienda_id', 'stock_anterior', 'stock_posterior', 'referencia', 'compra_detalle_id']);
        });
    }
};
