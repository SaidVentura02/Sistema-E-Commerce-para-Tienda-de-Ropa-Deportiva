@extends('layouts.tienda')
@section('titulo', 'Mis facturas | Sport Center')

@section('content')
<div class="container-xl py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom pb-3 mb-4">
        <div>
            <p class="small text-uppercase text-muted mb-1">Sport Center / Mi cuenta</p>
            <h1 class="h2 fw-bold text-uppercase mb-1"><i class="bi bi-receipt me-2"></i>Mis facturas</h1>
            <p class="text-muted mb-0">Consulta tus comprobantes fiscales de todas las sucursales.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dark rounded-0" href="{{ route('perfil.index') }}">Mi perfil</a>
            <a class="btn btn-outline-dark rounded-0" href="{{ route('pedidos.index') }}">Mis pedidos</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-sm-4">
            <div class="border bg-white p-3 h-100">
                <span class="small text-muted text-uppercase">Comprobantes encontrados</span>
                <p class="h3 fw-bold mb-0">{{ $facturas->total() }}</p>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="border bg-white p-3 h-100">
                <span class="small text-muted text-uppercase">Facturas emitidas</span>
                <p class="h3 fw-bold mb-0">{{ (int) $resumen->cantidad }}</p>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="border bg-dark text-white p-3 h-100" style="border-top: 4px solid #d4fa64 !important;">
                <span class="small text-uppercase">Total facturado vigente</span>
                <p class="h3 fw-bold mb-0 text-break">L {{ number_format((float) $resumen->total, 2) }}</p>
            </div>
        </div>
    </div>
    <p class="small text-muted mb-4">Indicadores según los filtros seleccionados. Las facturas anuladas no se suman al total facturado.</p>

    <form method="GET" action="{{ route('facturas.cliente.index') }}" class="border bg-light p-3 p-lg-4 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label for="correlativo" class="form-label small fw-bold">Número de factura</label>
                <input class="form-control rounded-0" type="text" id="correlativo" name="correlativo" maxlength="19" value="{{ $filtros['correlativo'] ?? '' }}" placeholder="Ej. 001-001-01-00000001" aria-describedby="ayuda-correlativo">
                <div class="form-text" id="ayuda-correlativo">Número completo o últimos 8 dígitos.</div>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small fw-bold" for="desde">Desde</label>
                <input class="form-control rounded-0" type="date" id="desde" name="desde" value="{{ $filtros['desde'] ?? '' }}">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small fw-bold" for="hasta">Hasta</label>
                <input class="form-control rounded-0" type="date" id="hasta" name="hasta" value="{{ $filtros['hasta'] ?? '' }}">
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label small fw-bold" for="tienda_id">Sucursal emisora</label>
                <select class="form-select rounded-0" id="tienda_id" name="tienda_id">
                    <option value="">Todas</option>
                    @foreach($tiendas as $tienda)
                        <option value="{{ $tienda->id }}" @selected((string) ($filtros['tienda_id'] ?? '') === (string) $tienda->id)>{{ $tienda->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label small fw-bold" for="estado">Estado</label>
                <select class="form-select rounded-0" id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="EMITIDA" @selected(($filtros['estado'] ?? '') === 'EMITIDA')>Emitida</option>
                    <option value="ANULADA" @selected(($filtros['estado'] ?? '') === 'ANULADA')>Anulada</option>
                </select>
            </div>
            <div class="col-12 d-flex flex-wrap justify-content-end gap-2">
                <a class="btn btn-outline-dark rounded-0" href="{{ route('facturas.cliente.index') }}">Limpiar filtros</a>
                <button class="btn btn-dark rounded-0" type="submit"><i class="bi bi-search me-1"></i>Buscar facturas</button>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Historial de comprobantes</h2>
        @if($facturas->count())
            <span class="small text-muted">{{ $facturas->firstItem() }}–{{ $facturas->lastItem() }} de {{ $facturas->total() }}</span>
        @endif
    </div>
    @forelse($facturas as $factura)
        <article class="border bg-white p-3 p-md-4 mb-3" aria-label="Factura {{ $factura->numero_factura_formateado }}">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-lg-5">
                    <p class="small text-muted text-uppercase mb-1">Factura SAR</p>
                    <h3 class="h6 fw-bold font-monospace text-break mb-1">{{ $factura->numero_factura_formateado }}</h3>
                    <p class="small text-muted mb-1">{{ $factura->fecha_emision->format('d/m/Y H:i') }} · {{ $factura->caiRango?->tienda?->nombre ?? 'Sucursal no disponible' }}</p>
                    <p class="small mb-0">Pedido: {{ $factura->pedido?->numero_pedido ?? 'No disponible' }}</p>
                </div>
                <div class="col-12 col-sm-4 col-lg-3">
                    <span class="badge rounded-0 {{ $factura->estado === 'EMITIDA' ? 'bg-success' : 'bg-secondary' }}">{{ $factura->estado === 'EMITIDA' ? 'Emitida' : 'Anulada' }}</span>
                    <p class="h5 fw-bold mt-2 mb-0">L {{ number_format((float) $factura->total, 2) }}</p>
                    @if($factura->estado === 'ANULADA')<small class="text-muted">Importe del documento anulado</small>@endif
                </div>
                <div class="col-12 col-sm-8 col-lg-4">
                    <div class="d-flex flex-wrap justify-content-md-end gap-2">
                        <a class="btn btn-dark rounded-0" href="{{ route('factura.sar', ['id' => $factura->id]) }}"><i class="bi bi-receipt me-1"></i>Ver factura</a>
                        <a class="btn btn-outline-dark rounded-0" href="{{ route('factura.pdf', ['id' => $factura->id]) }}"><i class="bi bi-file-earmark-pdf me-1"></i>Descargar PDF</a>
                        <a class="btn btn-outline-dark rounded-0" href="{{ route('factura.sar', ['id' => $factura->id, 'formato' => 'termico']) }}"><i class="bi bi-printer me-1"></i>Tirilla</a>
                    </div>
                </div>
            </div>
        </article>
    @empty
        <div class="border p-4 p-md-5 text-center">
            <i class="bi bi-receipt display-5 text-muted" aria-hidden="true"></i>
            <h3 class="h5 fw-bold mt-3">No se encontraron facturas</h3>
            <p class="text-muted mb-3">Cuando tengas comprobantes emitidos, aparecerán aquí. Si estás filtrando, prueba otras opciones.</p>
            <a class="btn btn-outline-dark rounded-0" href="{{ route('facturas.cliente.index') }}">Ver todas mis facturas</a>
            <a class="btn btn-dark rounded-0" href="{{ route('catalogo.index') }}">Explorar catálogo</a>
        </div>
    @endforelse
    @if($facturas->hasPages())
        <div class="mt-4">{{ $facturas->links('pagination::bootstrap-5') }}</div>
    @endif
    <p class="small text-muted mt-4">Descargar PDF genera un archivo directamente. Para imprimir en papel, abre el comprobante normal o la tirilla. Facturas de simulación académica.</p>
</div>
@endsection
