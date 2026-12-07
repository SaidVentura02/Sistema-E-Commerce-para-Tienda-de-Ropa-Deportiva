<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variante_id')->constrained('variantes_productos')->restrictOnDelete();
            $table->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $table->integer('stock')->default(0);
            $table->timestamps();
            $table->unique(['variante_id', 'tienda_id'], 'uq_inventarios_variante_tienda');
            $table->index(['tienda_id', 'stock'], 'idx_inventarios_tienda_stock');
        });

        DB::statement('ALTER TABLE inventarios ADD CONSTRAINT chk_inventarios_stock CHECK (stock >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventarios');
    }
};
