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
        Schema::table('carritos', function (Blueprint $table) {
            $table->foreignId('tienda_id')->after('user_id')->constrained('tiendas')->restrictOnDelete();
            $table->unique(['user_id', 'tienda_id'], 'carritos_usuario_tienda_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carritos', function (Blueprint $table) {
            $table->dropUnique('carritos_usuario_tienda_unique');
            $table->dropConstrainedForeignId('tienda_id');
        });
    }
};
