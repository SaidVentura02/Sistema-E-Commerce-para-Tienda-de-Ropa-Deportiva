@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

    @php
        $ventasEntero = number_format(floor($ventasMes), 0);
        $ventasDecimales = str_pad((string) round(($ventasMes - floor($ventasMes)) * 100), 2, '0', STR_PAD_LEFT);

        $ticketEntero = number_format(floor($ticketPromedio), 0);
        $ticketDecimales = str_pad((string) round(($ticketPromedio - floor($ticketPromedio)) * 100), 2, '0', STR_PAD_LEFT);

        $maxDia = collect($ventas7Dias)->max('monto') ?: 1;
        $iconosInventario = [
            ['clase' => 'product-one', 'icono' => 'bi-box-seam'],
            ['clase' => 'product-two', 'icono' => 'bi-lightning'],
            ['clase' => 'product-three', 'icono' => 'bi-exclamation-circle'],
        ];
    @endphp

    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow"><span class="eyebrow-bar"></span> CENTRO DE OPERACIONES</div>
            <h1>Tu tienda en <span>movimiento.</span></h1>
            <p>Controla el pulso de tus ventas, pedidos e inventario desde un solo lugar.</p>
        </div>

        <div class="intro-tag"><i class="bi bi-database-check"></i> Datos en tiempo real · {{ ucfirst(\Carbon\Carbon::now()->locale('es')->translatedFormat('F Y')) }} <span class="tag-pulse"></span></div>
    </div>

    <section aria-label="Indicadores principales" class="mb-4">
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card featured-stat h-100">
                    <div class="stat-top"><span>Ventas del mes</span><i class="bi bi-arrow-up-right"></i></div>
                    <div class="stat-value">L {{ $ventasEntero }}<span>.{{ $ventasDecimales }}</span></div>
                    <div class="stat-bottom">
                        <span class="stat-trend">
                            <i class="bi {{ $variacionVentas >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                            {{ $variacionVentas >= 0 ? '+' : '' }}{{ number_format($variacionVentas, 1) }}%
                        </span>
                        <span>vs. mes anterior</span>
                    </div>
                    <div class="stat-shape" aria-hidden="true"></div>
                </article>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card h-100">
                    <div class="stat-top"><span>Pedidos registrados</span><span class="stat-icon"><i class="bi bi-bag-check"></i></span></div>
                    <div class="stat-value">{{ number_format($pedidosRegistrados) }}</div>
                    <div class="stat-bottom">
                        <span class="stat-trend">
                            <i class="bi {{ $variacionPedidos >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                            {{ $variacionPedidos >= 0 ? '+' : '' }}{{ number_format($variacionPedidos, 1) }}%
                        </span>
                        <span>este mes</span>
                    </div>
                </article>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card h-100">
                    <div class="stat-top"><span>Ticket promedio</span><span class="stat-icon"><i class="bi bi-receipt"></i></span></div>
                    <div class="stat-value">L {{ $ticketEntero }}<span>.{{ $ticketDecimales }}</span></div>
                    <div class="stat-bottom"><span class="stat-neutral">Por pedido del mes</span></div>
                </article>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card h-100">
                    <div class="stat-top"><span>Pedidos entregados</span><span class="stat-icon"><i class="bi bi-truck"></i></span></div>
                    <div class="stat-value">{{ number_format($pedidosEntregados) }}</div>
                    <div class="stat-bottom"><span class="stat-neutral">{{ $porcentajeEntregados }}% de los pedidos</span></div>
                </article>
            </div>
        </div>
    </section>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-8" id="ventas">
            <section class="panel-card h-100" aria-labelledby="titulo-ventas">
                <div class="section-heading d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div><div class="section-kicker">RENDIMIENTO</div><h2 id="titulo-ventas">Visión de las ventas</h2></div>
                    <span class="soft-label"><i class="bi bi-bar-chart-line"></i> Últimos 7 días</span>
                </div>
                <div class="chart-summary"><strong>L {{ number_format($totalSemana, 2) }}</strong><span>Ventas acumuladas de los últimos 7 días</span></div>
                <div class="sales-chart" role="img" aria-label="Gráfico de ventas de los últimos 7 días">
                    <div class="chart-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                    <div class="chart-columns">
                        @foreach($ventas7Dias as $dia)
                            @php
                                $altura = $dia['monto'] > 0 ? max(12, round(($dia['monto'] / $maxDia) * 100)) : 6;
                            @endphp
                            <div class="chart-column" title="{{ $dia['fecha'] }}: L {{ number_format($dia['monto'], 2) }}">
                                <span class="chart-bar {{ $dia['hoy'] ? 'chart-highlight' : '' }}" style="--bar-height:{{ $altura }}%"></span>
                                <small>{{ $dia['etiqueta'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-4" id="inventario">
            <section class="panel-card h-100" aria-labelledby="titulo-inventario">
                <div class="section-heading"><div class="section-kicker">ATENCIÓN REQUERIDA</div><h2 id="titulo-inventario">Inventario crítico</h2></div>
                <p class="section-description">Variantes con {{ $stockMinimo }} unidades o menos.</p>
                <!--aumenta o disminuye cual es el valor de stock minimo-->
                <form method="POST" action="{{ route('admin.configuraciones.stock-minimo') }}" class="bg-light rounded-3 p-3 mb-3">
                    @csrf
                    @method('PATCH')
                    <label for="stock_minimo" class="form-label small fw-semibold">Stock mínimo de alerta</label>
                    <div class="input-group input-group-sm">
                        <button type="button" class="btn btn-outline-secondary" id="btnDisminuirStock" aria-label="Disminuir umbral"><i class="bi bi-dash-lg"></i></button>
                        <input type="number" class="form-control text-center @error('stock_minimo') is-invalid @enderror" id="stock_minimo" name="stock_minimo" value="{{ old('stock_minimo', $stockMinimo) }}" min="0" max="999" step="1" required>
                        <button type="button" class="btn btn-outline-secondary" id="btnAumentarStock" aria-label="Aumentar umbral"><i class="bi bi-plus-lg"></i></button>
                        <button type="submit" class="btn btn-dark"><i class="bi bi-check-lg"></i></button>
                    </div>
                    @error('stock_minimo')
                        <small class="text-danger d-block mt-2">{{ $message }}</small>
                    @enderror
                    <small class="text-muted d-block mt-2">Se aplica a todas las variantes.</small>
                    @if(session('stock_actualizado'))
                        <small class="text-success d-block mt-2"><i class="bi bi-check-circle me-1"></i>{{ session('stock_actualizado') }}</small>
                    @endif
                </form>

                <div class="inventory-list overflow-auto pe-2" style="max-height: 340px;" tabindex="0" aria-label="Listado de variantes críticas">
                    @forelse($inventarioCritico as $idx => $item)
                        @php $estilo = $iconosInventario[$idx % count($iconosInventario)]; @endphp
                        <div class="inventory-item">
                            <span class="product-icon {{ $estilo['clase'] }}"><i class="bi {{ $estilo['icono'] }}"></i></span>
                            <span class="inventory-name">
                                <strong>{{ $item->producto }}</strong>
                                <small>Talla {{ $item->talla }} · {{ $item->color }}{{ $item->tienda ? ' · ' . $item->tienda : '' }}</small>
                            </span>
                            <span class="stock-chip">{{ $item->stock }} {{ (int) $item->stock === 1 ? 'ud.' : 'uds.' }}</span>
                        </div>
                    @empty
                        <div class="text-muted small py-3">
                            <i class="bi bi-check-circle-fill text-success me-1"></i> No hay variantes activas con {{ $stockMinimo }} unidades o menos.
                        </div>
                    @endforelse
                </div>
                <small class="text-muted d-block my-2">{{ $totalVariantesCriticas }} variantes críticas en total.</small>
                <div class="inventory-note"><i class="bi bi-exclamation-triangle"></i> Umbral de alerta: stock menor o igual a {{ $stockMinimo }}</div>
            </section>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8" id="pedidos">
            <section class="panel-card" aria-labelledby="titulo-pedidos">
                <div class="section-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div><div class="section-kicker">OPERACIONES</div><h2 id="titulo-pedidos">Pedidos recientes</h2></div>
                    <span class="soft-label">Últimos movimientos</span>
                </div>
                <div class="table-responsive">
                    <table class="table orders-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">PEDIDO</th>
                                <th scope="col">SUCURSAL</th>
                                <th scope="col">TOTAL</th>
                                <th scope="col">ESTADO</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ultimosPedidos as $pedido)
                                @php
                                    $estadoUpper = strtoupper((string) $pedido->estado);
                                    [$claseEstado, $textoEstado] = match ($estadoUpper) {
                                        'ENTREGADO', 'COMPLETADO' => ['status-done', 'Entregado'],
                                        'ENVIADO', 'EN_CAMINO'    => ['status-transit', 'Enviado'],
                                        'PREPARANDO', 'PAGADO'    => ['status-preparing', 'Preparando'],
                                        'CANCELADO'               => ['status-pending', 'Cancelado'],
                                        default                   => ['status-pending', ucfirst(strtolower($estadoUpper ?: 'Pendiente'))],
                                    };
                                    $fechaPed = \Carbon\Carbon::parse($pedido->created_at)->locale('es');
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $pedido->numero_pedido ?: ('#PED-' . $pedido->id) }}</strong>
                                        <small>{{ $fechaPed->translatedFormat('d M · H:i') }}</small>
                                    </td>
                                    <td>{{ $pedido->tienda ?? 'Sucursal principal' }}</td>
                                    <td class="fw-semibold">L {{ number_format((float) $pedido->total, 2) }}</td>
                                    <td><span class="order-status {{ $claseEstado }}"><span></span> {{ $textoEstado }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Aún no hay pedidos registrados en el sistema.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-4" id="actividad">
            <section class="panel-card h-100" aria-labelledby="titulo-actividad">
                <div class="section-heading"><div class="section-kicker">ACTUALIZACIONES</div><h2 id="titulo-actividad">Actividad reciente</h2></div>
                <div class="timeline">
                    @foreach($ultimosPedidos->take(3) as $pedAct)
                        @php
                            $estAct = strtoupper((string) $pedAct->estado);
                            $dotClase = match ($estAct) {
                                'ENTREGADO', 'COMPLETADO' => 'bright',
                                'CANCELADO'               => 'orange',
                                default                   => '',
                            };
                            $tituloAct = match ($estAct) {
                                'ENTREGADO', 'COMPLETADO' => 'Pedido entregado',
                                'ENVIADO', 'EN_CAMINO'    => 'Pedido en ruta',
                                default                   => 'Nuevo pedido registrado',
                            };
                        @endphp
                        <div class="timeline-item">
                            <span class="timeline-dot {{ $dotClase }}"></span>
                            <div>
                                <strong>{{ $tituloAct }}</strong>
                                <p>{{ $pedAct->numero_pedido ?: ('#PED-' . $pedAct->id) }} · {{ $pedAct->tienda ?? 'Tienda' }} (L {{ number_format((float) $pedAct->total, 2) }})</p>
                                <small>{{ \Carbon\Carbon::parse($pedAct->created_at)->locale('es')->diffForHumans() }}</small>
                            </div>
                        </div>
                    @endforeach

                    @if($inventarioCritico->isNotEmpty())
                        @php $alertaStock = $inventarioCritico->first(); @endphp
                        <div class="timeline-item">
                            <span class="timeline-dot orange"></span>
                            <div>
                                <strong>Alerta de inventario</strong>
                                <p>{{ $alertaStock->producto }} ({{ $alertaStock->talla }}) con {{ $alertaStock->stock }} {{ (int) $alertaStock->stock === 1 ? 'unidad' : 'unidades' }}.</p>
                                <small>Stock crítico en {{ $alertaStock->tienda ?? 'sucursal' }}</small>
                            </div>
                        </div>
                    @endif

                    @if($ultimosPedidos->isEmpty() && $inventarioCritico->isEmpty())
                        <div class="text-muted small py-2">Sin actividad reciente registrada.</div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const stock = document.getElementById('stock_minimo');
    document.getElementById('btnDisminuirStock').addEventListener('click', () => stock.value = Math.max(0, (parseInt(stock.value) || 0) - 1));
    document.getElementById('btnAumentarStock').addEventListener('click', () => stock.value = Math.min(999, (parseInt(stock.value) || 0) + 1));
});
</script>
@endpush