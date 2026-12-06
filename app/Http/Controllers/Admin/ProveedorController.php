<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use App\Models\Departamento;
use App\Models\Marca;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProveedorController extends Controller
{
    public function index()
    {
        return view('admin.proveedores.index');
    }

    public function listado()
    {
        $proveedores = Proveedor::with('municipio.departamento')->withCount(['marcas', 'productos'])->orderBy('nombre')->get();
        return response()->json($proveedores);
    }

    public function show(Proveedor $proveedor)
    {
        $proveedor->load(['municipio.departamento', 'marcas']);
        $proveedor->loadCount(['marcas', 'productos']);
        return response()->json($proveedor);
    }

    public function store(Request $request)
    {
        $datos = $this->validarDatos($request);
        unset($datos['departamento_id']);
        $datos['activo'] = true;
        $proveedor = Proveedor::create($datos);
        return response()->json($proveedor->load('municipio.departamento'), 201);
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $datos = $this->validarDatos($request, $proveedor);
        unset($datos['departamento_id']);
        $proveedor->update($datos);
        return response()->json($proveedor->load('municipio.departamento'));
    }

    public function cambiarEstado(Request $request, Proveedor $proveedor)
    {
        $datos = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);

        $proveedor->update($datos);
        return response()->json(['message' => $proveedor->activo ? 'Proveedor activado correctamente.' : 'Proveedor desactivado correctamente.','proveedor' => $proveedor,]);
    }

    public function departamentos()
    {
        return response()->json(Departamento::orderBy('nombre')->get(['id', 'codigo', 'nombre']));
    }

    public function municipios(Departamento $departamento)
    {
        return response()->json($departamento->municipios()->orderBy('nombre')->get(['id', 'departamento_id', 'codigo', 'nombre']));
    }

    public function marcasDisponibles()
    {
        return response()->json(Marca::orderBy('nombre')->get(['id', 'nombre']));
    }

    public function actualizarMarcas(Request $request, Proveedor $proveedor)
    {
        $datos = $request->validate(['marcas' => ['present', 'array'],'marcas.*' => ['required', 'integer', 'distinct', 'exists:marcas,id'], ]);

        DB::transaction(function () use ($proveedor, $datos) {
            $proveedor = Proveedor::lockForUpdate()->findOrFail($proveedor->id);
            $marcasActuales = $proveedor->marcas()->pluck('marcas.id')->all();
            $marcasRetiradas = array_diff($marcasActuales, $datos['marcas']);

            if ($proveedor->productos()->wherePivot('activo', true)->whereIn('productos.marca_id', $marcasRetiradas)->exists()) {
                throw ValidationException::withMessages(['marcas' => 'Debe desactivar los productos suministrados de una marca antes de retirarla.',]);
            }

            $proveedor->marcas()->sync($datos['marcas']);
        });

        return response()->json([
            'message' => 'Marcas del proveedor actualizadas correctamente.',
            'marcas' => $proveedor->marcas()->orderBy('nombre')->get(),
        ]);
    }

    public function productosDisponibles(Proveedor $proveedor)
    {
        $marcas = $proveedor->marcas()->pluck('marcas.id');

        $productos = Producto::with(['marca:id,nombre', 'tienda:id,nombre'])
            ->whereIn('marca_id', $marcas)
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'marca_id', 'tienda_id', 'precio', 'activo']);

        return response()->json($productos);
    }

    public function productos(Proveedor $proveedor)
    {
        $productos = $proveedor->productos()
            ->with(['marca:id,nombre', 'tienda:id,nombre'])
            ->orderBy('productos.nombre')
            ->get([
                'productos.id',
                'productos.nombre',
                'productos.marca_id',
                'productos.tienda_id',
                'productos.precio',
                'productos.activo'
            ]);

        return response()->json($productos);
    }

    public function guardarProducto(Request $request, Proveedor $proveedor)
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'exists:productos,id'],
            'costo_referencia' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'codigo_proveedor' => ['nullable', 'string', 'max:80'],
        ]);

        DB::transaction(function () use ($proveedor, $datos) {
            $proveedor = Proveedor::lockForUpdate()->findOrFail($proveedor->id);
            $producto = Producto::findOrFail($datos['producto_id']);

            if (!$producto->activo) {
                throw ValidationException::withMessages(['producto_id' => 'El producto seleccionado se encuentra inactivo.',]);
            }

            if (!$proveedor->marcas()->where('marcas.id', $producto->marca_id)->exists()) {
                throw ValidationException::withMessages(['producto_id' => 'El proveedor no distribuye la marca de este producto.',]);
            }

            $proveedor->productos()->syncWithoutDetaching([
                $producto->id => [
                    'costo_referencia' => $datos['costo_referencia'] ?? null,
                    'codigo_proveedor' => $datos['codigo_proveedor'] ?? null,
                    'activo' => true,
                ],
            ]);
        });

        return response()->json([
            'message' => 'Información comercial del producto guardada correctamente.',
        ]);
    }

    public function cambiarEstadoProducto(Request $request, Proveedor $proveedor, Producto $producto)
    {
        $datos = $request->validate(['activo' => ['required', 'boolean'],]);

        DB::transaction(function () use ($proveedor, $producto, $datos) {
            $proveedor = Proveedor::lockForUpdate()->findOrFail($proveedor->id);

            if (!$proveedor->productos()->where('productos.id', $producto->id)->exists()) {
                abort(404, 'El producto no está asociado a este proveedor.');
            }

            if ($datos['activo']) {
                if (!$producto->activo || !$proveedor->marcas()->where('marcas.id', $producto->marca_id)->exists()) {
                    throw ValidationException::withMessages(['producto_id' => 'No se puede activar un producto inactivo o cuya marca no distribuye el proveedor.',]);
                }
            }

            $proveedor->productos()->updateExistingPivot($producto->id, ['activo' => $datos['activo'],]);
        });

        return response()->json(['message' => $datos['activo'] ? 'Oferta comercial activada correctamente.' : 'Oferta comercial desactivada correctamente.',]);
    }

    public function compararCostos(Producto $producto)
    {
        $proveedores = $producto->proveedores()
            ->where('proveedores.activo', true)
            ->wherePivot('activo', true)
            ->whereNotNull('proveedores_productos.costo_referencia')
            ->orderBy('proveedores_productos.costo_referencia')
            ->get(['proveedores.id', 'proveedores.nombre', 'proveedores.activo']);

        return response()->json([
            'producto' => $producto->only(['id', 'nombre', 'precio', 'marca_id', 'tienda_id', 'activo']),
            'proveedores' => $proveedores,
        ]);
    }

    private function validarDatos(Request $request, ?Proveedor $proveedor = null): array
    {
        $nombreUnico = Rule::unique('proveedores', 'nombre');
        $rtnUnico = Rule::unique('proveedores', 'rtn');

        if ($proveedor) {
            $nombreUnico->ignore($proveedor->id);
            $rtnUnico->ignore($proveedor->id);
        }

        return $request->validate([
            'nombre' => ['required', 'string', 'max:150', $nombreUnico],
            'rtn' => ['required', 'regex:/^[0-9]{14}$/', $rtnUnico],
            'departamento_id' => ['required', 'exists:departamentos,id'],
            'municipio_id' => ['required', Rule::exists('municipios', 'id')->where('departamento_id', $request->input('departamento_id'))],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
