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
        Schema::table('proveedores_productos', function (Blueprint $table) {
            $table->decimal('costo_referencia', 12, 2)->nullable();
            $table->string('codigo_proveedor', 80)->nullable();
            $table->boolean('activo')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proveedores_productos', function (Blueprint $table) {
            $table->dropColumn(['costo_referencia', 'codigo_proveedor', 'activo']);
        });
    }
};
