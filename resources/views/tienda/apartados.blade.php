@extends('layouts.tienda')
@section('titulo', 'Mis apartados | Sport Center')
@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom pb-3 mb-4">
        <div><p class="small text-uppercase text-muted mb-1">Sport Center</p><h1 class="h2 fw-bold text-uppercase">Mis apartados</h1></div>
        <a class="btn btn-outline-dark rounded-0" href="{{ route('carrito.index') }}">Ir al carrito</a>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <p class="text-muted">Las unidades se reservan durante 48 horas en la sucursal elegida. El precio final se verifica al comprar.</p>
    @forelse($apartados as $a)
        @php($vigente = $a->estado === 'ACTIVO' && \Illuminate\Support\Carbon::parse($a->fecha_expiracion)->isFuture())
        <article class="border p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-3">
                <div><h2 class="h5 fw-bold mb-1">{{ $a->variante?->producto?->nombre ?? 'Producto' }}</h2>
                    <p class="small mb-1">{{ $a->variante?->talla?->nombre }} · {{ $a->variante?->color?->nombre }} · {{ $a->tienda?->nombre }}</p>
                    <p class="mb-1">Unidades: {{ $a->cantidad }}</p>
                    <span class="badge {{ $vigente ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $vigente ? 'ACTIVO' : ($a->estado === 'ACTIVO' ? 'EXPIRADO' : $a->estado) }}</span>
                </div>
                <div><p class="small mb-1">Vence: {{ \Illuminate\Support\Carbon::parse($a->fecha_expiracion)->timezone('America/Tegucigalpa')->format('d/m/Y H:i') }} (HN)</p>
                    @if($vigente)<strong data-expira="{{ \Illuminate\Support\Carbon::parse($a->fecha_expiracion)->timestamp }}">Calculando tiempo restante…</strong>@endif
                </div>
            </div>
            @if($vigente)
                <div class="d-flex gap-2 flex-wrap mt-3">
                    <form method="POST" action="{{ route('apartados.comprar', $a->id) }}">@csrf<button class="btn btn-dark rounded-0" type="submit">Llevar al carrito</button></form>
                    <form method="POST" action="{{ route('apartados.cancelar', $a->id) }}">@csrf @method('DELETE')<button class="btn btn-outline-dark rounded-0" type="submit">Cancelar apartado</button></form>
                </div>
            @endif
        </article>
    @empty
        <p class="border p-4 text-center">Todavía no tienes apartados. <a href="{{ route('catalogo.index') }}">Explorar catálogo</a></p>
    @endforelse
    {{ $apartados->links() }}
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/apartados.js') }}" defer></script>
@endpush
