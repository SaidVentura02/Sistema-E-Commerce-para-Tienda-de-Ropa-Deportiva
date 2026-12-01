@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow"><span class="eyebrow-bar"></span> CENTRO DE OPERACIONES</div>
            <h1>Tu tienda en <span>movimiento.</span></h1>
            <p>Controla el pulso de tus ventas, pedidos e inventario desde un solo lugar.</p>
        </div>
    </div>

    <section aria-label="Indicadores principales" class="mb-4">
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card featured-stat h-100">
                    <div class="stat-top"><span>Ventas del mes</span><i class="bi bi-arrow-up-right"></i></div>
                    <div class="stat-value">L {{ number_format($totalVentas,2) }}</div>
                    
                    <div class="stat-shape" aria-hidden="true"></div>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card h-100">
                    <div class="stat-top"><span>Pedidos registrados</span><span class="stat-icon"><i class="bi bi-bag-check"></i></span></div>
                    <div class="stat-value">{{ $totalPedidos }}</div>
                    
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card h-100">
                    <div class="stat-top"><span>Promedio de ingresos</span><span class="stat-icon"><i class="bi bi-receipt"></i></span></div>
                    <div class="stat-value">L {{ number_format($promedioIngresos, 2) }}</div>
                    <div class="stat-bottom"><span class="stat-neutral">Por pedido</span></div>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card h-100">
                    <div class="stat-top"><span>Pedidos entregados</span><span class="stat-icon"><i class="bi bi-truck"></i></span></div>
                    <div class="stat-value">{{ $pedidosEntregado }}</div>
                    
                </article>
            </div>
        </div>
    </section>

    <div class="row g-3">
        <div class="col-12 col-xl-8" id="pedidos">
            <section class="panel-card" aria-labelledby="titulo-pedidos">
                <div class="section-heading d-flex flex-wrap justify-content-between align-items-center gap-2"><div><div class="section-kicker">OPERACIONES</div><h2 id="titulo-pedidos">Pedidos recientes</h2></div><span class="soft-label">Últimos movimientos</span></div>
                <div class="table-responsive">
                    <table class="table orders-table align-middle mb-0">
                        <thead><tr><th scope="col">PEDIDO</th><th scope="col">ENTREGA</th><th scope="col">ESTADO</th></tr></thead>
                        <tbody>
                            @foreach($listaPedidos as $pedido)
                            <tr><td><strong>{{ $pedido->numero_pedido }}</strong></td><td class="fw-semibold">{{ $pedido->tipo_entrega }}</td><td><span class="order-status"><span></span> {{ $pedido->estado }}</span></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-4" id="inventario">
            <section class="panel-card h-100" aria-labelledby="titulo-inventario">
                <div class="section-heading"><div class="section-kicker">ATENCIÓN REQUERIDA</div><h2 id="titulo-inventario">Inventario crítico</h2></div>
                <p class="section-description">Variantes con 3 unidades o menos.</p>
                <div class="inventory-list">
                    @foreach($listaDesabasto as $producto)
                    <div class="inventory-item"><span class="product-icon"><i class="bi bi-exclamation-diamond-fill"></i></span><span class="inventory-name"><strong>{{ $producto->pNombre }}</strong><small>{{$producto->tNombre}} · {{ $producto->cNombre }}</small></span><span class="stock-chip">{{ $producto->stock}} uds.</span></div>
                    @endforeach
                </div>
                <div class="inventory-note"><i class="bi bi-exclamation-triangle"></i> Umbral de alerta: stock ≤ 3</div>
            </section>
        </div>
    </div>
@endsection
