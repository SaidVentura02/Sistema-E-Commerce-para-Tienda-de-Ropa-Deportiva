<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioMatrizRequest;
use App\Models\Inventario;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\VarianteProducto;
use App\Services\ApartadoService;
use App\Services\InventarioService;
use Illuminate\Http\Request;

class MatrizInventarioController extends Controller
{
    public function index(Request $request)
    {
        $datos = $request->validate(['buscar' => 'nullable|string|max:100', 'producto_id' => 'nullable|integer|min:1', 'tienda_id' => 'nullable|integer|min:1']);
        $buscar = trim($datos['buscar'] ?? '');
        $tiendas = Tienda::where('activa', true)->orderBy('nombre')->get(['id', 'nombre']);
        $tienda = $tiendas->firstWhere('id', (int) ($datos['tienda_id'] ?? 0)) ?? $tiendas->first();
        $productos = Producto::query()->select('id', 'nombre', 'activo')
            ->when($buscar !== '', fn ($q) => $q->where('nombre', 'like', '%' . $buscar . '%'))
            ->orderBy('nombre')->orderBy('id')->paginate(20)->withQueryString();
        $producto = !empty($datos['producto_id']) ? Producto::select('id', 'nombre', 'activo')->findOrFail($datos['producto_id']) : null;
        $tallas = collect(); $colores = collect(); $celdas = collect();
        if ($producto && $tienda) {
            $variantes = VarianteProducto::where('producto_id', $producto->id)->with(['talla:id,nombre,tipo,orden', 'color:id,nombre'])->get(['id','producto_id','talla_id','color_id','activo','sku']);
            $ids = $variantes->pluck('id');
            $fisicos = Inventario::where('tienda_id', $tienda->id)->whereIn('variante_id', $ids)->pluck('stock', 'variante_id');
            $reservados = ApartadoService::vigentes()->where('tienda_id', $tienda->id)->whereIn('variante_id', $ids)
                ->selectRaw('variante_id, SUM(cantidad) as total')->groupBy('variante_id')->pluck('total','variante_id');
            $tallas = $variantes->pluck('talla')->filter()->unique('id')->sortBy('orden');
            $colores = $variantes->pluck('color')->filter()->unique('id')->sortBy('nombre');
            $celdas = $variantes->map(function ($v) use ($fisicos, $reservados, $producto) {
                $fisico = (int) ($fisicos[$v->id] ?? 0);
                $reserva = (int) ($reservados[$v->id] ?? 0);
                return ['variante' => $v, 'fisico' => $fisico, 'reservado' => $reserva,
                    'disponible' => max(0, $fisico - $reserva), 'activo' => $v->activo && $producto->activo];
            })->keyBy(fn ($c) => $c['variante']->color_id . ':' . $c['variante']->talla_id);
        }
        $puedeAjustar = in_array($request->user()->role?->nombre, ['Administrador', 'Operador', 'Bodeguero'], true);
        return view('admin.matriz-inventario', compact('productos','producto','tiendas','tienda','tallas','colores','celdas','buscar','puedeAjustar'));
    }

    public function ajustar(InventarioMatrizRequest $request, VarianteProducto $variante, InventarioService $inventario)
    {
        $datos = $request->validated();
        $inventario->ajustarStock($variante->id, $datos['tienda_id'], $datos['stock'], $request->user()->id, $datos['motivo'], $datos['stock_esperado']);
        return redirect()->route('admin.inventarios.matriz', ['producto_id' => $variante->producto_id, 'tienda_id' => $datos['tienda_id']])->with('success','Existencias actualizadas.');
    }
}
