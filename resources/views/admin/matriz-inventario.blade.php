@extends('layouts.admin')
@section('title','Matriz de inventario')
@section('content')
<section class="container-fluid py-3">
    <div class="mb-4"><p class="text-uppercase small text-muted mb-1">Inventario por sucursal</p><h1 class="h3 fw-bold">Matriz de tallas × colores</h1></div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="GET" action="{{ route('admin.inventarios.matriz') }}" class="card card-body mb-3">
        @if($producto)<input type="hidden" name="producto_id" value="{{ $producto->id }}">@endif
        <div class="row g-2 align-items-end"><div class="col-md-5"><label for="buscar" class="form-label">Buscar producto</label><input id="buscar" name="buscar" class="form-control" value="{{ $buscar }}" maxlength="100"></div>
        <div class="col-md-5"><label for="tienda_id" class="form-label">Sucursal</label><select name="tienda_id" id="tienda_id" class="form-select">@foreach($tiendas as $t)<option value="{{ $t->id }}" @selected($tienda?->id === $t->id)>{{ $t->nombre }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-dark w-100">Consultar</button></div></div>
    </form>
    @if($producto && $tienda)
        <div class="card card-body mb-4"><h2 class="h5 fw-bold">{{ $producto->nombre }} · {{ $tienda->nombre }}</h2><p class="small text-muted">Cada celda muestra existencias físicas, apartadas y disponibles. Crítico: 1 a 3; agotado: 0; disponible: 4 o más. — indica que no existe esa combinación.</p>
        <div class="table-responsive"><table class="table table-bordered align-middle"><thead><tr><th>Color / talla</th>@foreach($tallas as $talla)<th class="text-center">{{ $talla->nombre }}<small class="d-block text-muted">{{ $talla->tipo }}</small></th>@endforeach</tr></thead><tbody>
        @foreach($colores as $color)<tr><th>{{ $color->nombre }}</th>@foreach($tallas as $talla)
            @php($c = $celdas->get($color->id . ':' . $talla->id))
            <td class="text-center">
                @if($c)
                    <span class="badge {{ !$c['activo'] ? 'text-bg-secondary' : ($c['disponible'] === 0 ? 'text-bg-danger' : ($c['disponible'] <= 3 ? 'text-bg-warning' : 'text-bg-success')) }}">{{ $c['activo'] ? $c['disponible'] . ' disponibles' : 'Inactivo' }}</span>
                    <small class="d-block">Físico: {{ $c['fisico'] }} · Apartado: {{ $c['reservado'] }}</small>
                    @if($puedeAjustar && $c['activo'])<details class="mt-2"><summary class="small">Ajustar</summary>
                    <form method="POST" action="{{ route('admin.inventarios.matriz.ajustar', $c['variante']->id) }}" class="text-start" style="min-width:150px">@csrf
                    <input type="hidden" name="tienda_id" value="{{ $tienda->id }}"><input type="hidden" name="stock_esperado" value="{{ $c['fisico'] }}">
                    <label class="small">Stock físico nuevo<input type="number" class="form-control form-control-sm" name="stock" min="{{ $c['reservado'] }}" max="999999" required value="{{ $c['fisico'] }}"></label>
                    <label class="small mt-1">Motivo<input class="form-control form-control-sm" name="motivo" required maxlength="150"></label>
                    <button class="btn btn-sm btn-dark mt-2" type="submit">Guardar</button></form></details>@endif
                @else<span class="text-muted">—</span>@endif
            </td>
        @endforeach</tr>@endforeach</tbody></table></div></div>
    @endif
    <div class="card card-body"><h2 class="h5">Selecciona un producto</h2><div class="list-group list-group-flush">@forelse($productos as $p)<a class="list-group-item list-group-item-action" href="{{ route('admin.inventarios.matriz', ['producto_id'=>$p->id,'tienda_id'=>$tienda?->id,'buscar'=>$buscar,'page'=>$productos->currentPage()]) }}">{{ $p->nombre }} @unless($p->activo)<span class="text-muted">(inactivo)</span>@endunless</a>@empty<p>No se encontraron productos.</p>@endforelse</div>{{ $productos->links() }}</div>
</section>
@endsection
