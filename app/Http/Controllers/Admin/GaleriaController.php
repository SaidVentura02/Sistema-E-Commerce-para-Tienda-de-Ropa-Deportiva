<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GaleriaFotoRequest;
use App\Models\Producto;
use App\Services\GaleriaFotoService;
use Illuminate\Http\Request;

class GaleriaController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate(['buscar'=>'nullable|string|max:100','producto_id'=>'nullable|integer|min:1']);
        $buscar = trim($filtros['buscar'] ?? '');
        $productos = Producto::select('id','nombre','activo','temporada')->when($buscar!=='',fn($q)=>$q->where('nombre','like','%'.$buscar.'%'))
            ->orderBy('nombre')->orderBy('id')->paginate(20)->withQueryString();
        $producto = !empty($filtros['producto_id']) ? Producto::select('id','nombre','activo','temporada')->with(['imagenes'=>fn($q)=>$q->where('es_principal',false)->where('orden','>',0)->orderBy('orden')])->findOrFail($filtros['producto_id']) : null;
        return view('admin.galeria-temporada',compact('productos','producto','buscar'));
    }
    public function store(GaleriaFotoRequest $request, Producto $producto, GaleriaFotoService $servicio)
    {
        $servicio->guardar($producto,$request->file('fotos'));
        return redirect()->route('admin.galeria.index',['producto_id'=>$producto->id])->with('success','Fotografías guardadas.');
    }
    public function temporada(Request $request, Producto $producto)
    {
        $datos = $request->validate(['temporada'=>'required|boolean']);
        $producto->forceFill(['temporada'=>(bool)$datos['temporada']])->save();
        return redirect()->route('admin.galeria.index',['producto_id'=>$producto->id])->with('success','Colección actualizada.');
    }
    public function retirar(Request $request, Producto $producto, int $foto)
    {
        // Quitar de la galeria sin eliminar el respaldo compartido ni tocar la foto principal.
        $imagen = $producto->imagenes()->whereKey($foto)->where('es_principal',false)->where('orden','>',0)->firstOrFail();
        $imagen->orden = 0; $imagen->save();
        return back()->with('success','Fotografía retirada de la galería.');
    }
}
