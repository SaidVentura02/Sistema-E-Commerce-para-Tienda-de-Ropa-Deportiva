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
            $table->string('motivo_salida', 40)->nullable();
            $table->string('destino', 150)->nullable();
            $table->string('destinatario', 150)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
     {
        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->dropColumn(['motivo_salida', 'destino', 'destinatario']);
        });
    }
};
