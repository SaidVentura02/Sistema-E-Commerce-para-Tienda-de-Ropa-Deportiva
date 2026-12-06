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
        DB::transaction(function () {
            if (DB::table('inventarios')->exists()) {
                throw new RuntimeException('El inventario ya contiene registros. Verifique las existencias antes de continuar.');
            }

            $variantes = DB::table('variantes_productos as v')->join('productos as p', 'p.id', '=', 'v.producto_id')->select('v.id as variante_id', 'p.tienda_id', 'v.stock')->orderBy('v.id')->lockForUpdate()->get();

            if ($variantes->contains(fn($v) => $v->stock < 0)) {
                throw new RuntimeException('Existen variantes con stock negativo.');
            }

            $fecha = now();

            foreach ($variantes->chunk(100) as $grupo) {
                DB::table('inventarios')->insert($grupo->map(fn($v) => [
                    'variante_id' => $v->variante_id,
                    'tienda_id' => $v->tienda_id,
                    'stock' => $v->stock,
                    'created_at' => $fecha,
                    'updated_at' => $fecha,
                ])->all());
            }

            $stock_original = (int) DB::table('variantes_productos')->sum('stock');
            $stock_inventario = (int) DB::table('inventarios')->sum('stock');

            if ($stock_original !== $stock_inventario) {
                throw new RuntimeException('Las existencias iniciales no coinciden.');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('No se puede revertir autom inicializar el inventario.');
    }
};
