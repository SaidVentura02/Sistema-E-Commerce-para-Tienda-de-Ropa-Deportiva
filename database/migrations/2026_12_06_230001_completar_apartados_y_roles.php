<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('apartados', function (Blueprint $table) {
            // Las reservas anteriores no identifican sucursal: no se les inventa una.
            $table->foreignId('tienda_id')->nullable()->constrained('tiendas')->restrictOnDelete();
            $table->index(['variante_id', 'tienda_id', 'estado', 'fecha_expiracion'], 'apartados_stock_idx');
        });
        foreach (['Vendedor' => 'Consulta de pedidos y facturas', 'Bodeguero' => 'Inventario, recepcion y despacho'] as $nombre => $descripcion) {
            if (!DB::table('roles')->where('nombre', $nombre)->exists()) {
                DB::table('roles')->insert(['nombre' => $nombre, 'descripcion' => $descripcion, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // No descartar reservas reales ni usuarios asignados a roles nuevos.
        if (DB::table('apartados')->whereNotNull('tienda_id')->exists()) {
            throw new RuntimeException('Existen apartados por sucursal; se requiere una reversión de datos planificada.');
        }
        Schema::table('apartados', function (Blueprint $table) {
            $table->dropIndex('apartados_stock_idx');
            $table->dropConstrainedForeignId('tienda_id');
        });
    }
};
