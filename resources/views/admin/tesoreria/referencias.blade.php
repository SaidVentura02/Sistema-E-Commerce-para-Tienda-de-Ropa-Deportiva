@extends('layouts.admin')

@section('title', 'Referencias bancarias')

@section('content')
<div class="page-intro mb-4">
    <h2>Referencias bancarias</h2>
    <p class="text-muted">Consulta y control de transferencias recibidas.</p>
</div>

<div class="panel-card p-4">
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-6">
            <input type="search" class="form-control" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar referencia bancaria">
        </div>
        <div class="col-md-4">
            <select name="estado" class="form-select">
                <option value="">Todos los estados</option>
                @foreach(['DISPONIBLE', 'CONSUMIDA', 'ANULADA'] as $estado)
                    <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ ucfirst(strtolower($estado)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-dark w-100"><i class="bi bi-search me-1"></i>Buscar</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr><th>Referencia</th><th>Fecha</th><th class="text-end">Importe</th><th>Estado</th><th>Pedido</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                @forelse($referencias as $referencia)
                    <tr>
                        <td class="fw-semibold">{{ $referencia->referencia }}</td>
                        <td>{{ $referencia->fecha_transferencia->format('d/m/Y') }}</td>
                        <td class="text-end">L {{ number_format((float) $referencia->monto, 2) }}</td>
                        <td><span class="badge text-bg-{{ $referencia->estado === 'DISPONIBLE' ? 'success' : ($referencia->estado === 'CONSUMIDA' ? 'secondary' : 'danger') }}">{{ $referencia->estado }}</span></td>
                        <td>{{ $referencia->pedido_id ?? '—' }}</td>
                        <td><button type="button" class="btn btn-sm btn-outline-secondary" data-referencia="{{ $referencia->referencia }}" title="Copiar referencia"><i class="bi bi-copy"></i></button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No hay referencias bancarias.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $referencias->links('pagination::bootstrap-5') }}
    <small class="text-muted">Entorno de demostración.</small>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('button[data-referencia]').forEach(boton => {
    bootstrap.Tooltip.getOrCreateInstance(boton);
    boton.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(boton.dataset.referencia);
            boton.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
        } catch (_) {
            boton.textContent = 'No se pudo copiar';
        }
    });
});
</script>
@endpush