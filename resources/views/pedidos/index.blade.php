@extends($esCliente ? 'layouts.tienda' : 'layouts.admin')

@section('titulo', 'Mis pedidos | Sport Center')
@section('title', 'Gestión de pedidos')

@section('content')
<div class="{{ $esCliente ? 'container-xl py-5' : '' }}">
    <div class="page-intro mb-4">
        <h1 class="fw-bold">{{ $esCliente ? 'Mis pedidos' : 'Gestión de pedidos' }}</h1>
        <p class="text-muted">{{ $esCliente ? 'Consulta el estado y seguimiento de tus compras.' : 'Control de pedidos, preparación y entregas.' }}</p>
        @if($esCliente)
            <a href="{{ route('facturas.cliente.index') }}" class="btn btn-outline-dark rounded-0"><i class="bi bi-receipt me-1"></i>Mis facturas</a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @php
        $estados = [
            'PENDIENTE' => 'Pendiente',
            'CONFIRMADO' => 'Confirmado',
            'PREPARANDO' => 'En preparación',
            'DESPACHADO' => 'En camino',
            'LISTO_RETIRO' => 'Listo para retirar',
            'ENTREGADO' => 'Entregado',
            'CANCELADO' => 'Cancelado'
        ];

        $indicadores = [
            ['titulo' => 'Total de pedidos', 'valor' => $resumen['total'], 'icono' => 'bag-check', 'color' => 'dark'],
            ['titulo' => 'En proceso', 'valor' => $resumen['pendientes'], 'icono' => 'truck', 'color' => 'dark'],
            ['titulo' => 'Entregados', 'valor' => $resumen['entregados'], 'icono' => 'check-circle', 'color' => 'success'],
            ['titulo' => 'Retrasados', 'valor' => $resumen['retrasados'], 'icono' => 'clock-history', 'color' => 'danger']
        ];
    @endphp

    <!--indicadores de pedidos-->
    <div class="row g-3 mb-4">
        @foreach($indicadores as $indicador)
            <div class="col-6 col-lg-3">
                <div class="card border h-100 rounded-{{ $esCliente ? '0' : '3' }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <small class="text-muted">{{ $indicador['titulo'] }}</small>
                            <i class="bi bi-{{ $indicador['icono'] }} fs-5 text-{{ $indicador['color'] }}"></i>
                        </div>
                        <h3 class="mt-2 mb-0 text-{{ $indicador['color'] }}">{{ $indicador['valor'] }}</h3>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!--filtros-->
    <div class="card border rounded-{{ $esCliente ? '0' : '3' }} mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('pedidos.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-semibold">Buscar pedido</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" name="buscar" class="form-control" value="{{ $filtros['buscar'] ?? '' }}" placeholder="{{ $esCliente ? 'Pedido, guía o transportista' : 'Pedido, cliente, guía o transportista' }}">
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small fw-semibold">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos</option>
                        @foreach($estados as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(($filtros['estado'] ?? '') === $clave)>{{ $nombre }}</option>
                        @endforeach
                        <option value="RETRASADO" @selected(($filtros['estado'] ?? '') === 'RETRASADO')>Retrasados</option>
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label small fw-semibold">Sucursal</label>
                    <select name="tienda_id" class="form-select">
                        <option value="">Todas</option>
                        @foreach($tiendas as $tienda)
                            <option value="{{ $tienda->id }}" @selected((string) ($filtros['tienda_id'] ?? '') === (string) $tienda->id)>{{ $tienda->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-3">
                    <label class="form-label small fw-semibold">Modalidad</label>
                    <select name="tipo_entrega" class="form-select">
                        <option value="">Todas</option>
                        <option value="DOMICILIO" @selected(($filtros['tipo_entrega'] ?? '') === 'DOMICILIO')>Entrega a domicilio</option>
                        <option value="RETIRO_TIENDA" @selected(($filtros['tipo_entrega'] ?? '') === 'RETIRO_TIENDA')>Retiro en tienda</option>
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label small fw-semibold">Desde</label>
                    <input type="date" name="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label small fw-semibold">Hasta</label>
                    <input type="date" name="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
                </div>
                <div class="col-12 col-lg-6 d-flex justify-content-end gap-2">
                    <a href="{{ route('pedidos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i>Limpiar</a>
                    <button type="submit" class="btn btn-dark"><i class="bi bi-funnel me-1"></i>Aplicar filtros</button>
                </div>
            </form>
        </div>
    </div>

    <p class="small text-muted mb-3">{{ $pedidos->total() }} pedidos encontrados</p>

    <!--listado de pedidos-->
    @forelse($pedidos as $pedido)
        @php
            $domicilio = $pedido->tipo_entrega === 'DOMICILIO';
            $flujo = ['CONFIRMADO', 'PREPARANDO', $domicilio ? 'DESPACHADO' : 'LISTO_RETIRO', 'ENTREGADO'];
            $posicion = array_search($pedido->estado, $flujo, true);
            $siguiente = $posicion !== false ? ($flujo[$posicion + 1] ?? null) : null;
            $retrasado = (bool) $pedido->retrasado;
        @endphp

        <div class="card border mb-3 rounded-{{ $esCliente ? '0' : '3' }}">
            <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <strong>{{ $pedido->numero_pedido }}</strong>
                    <div class="text-muted small">{{ \Carbon\Carbon::parse($pedido->fecha_pedido)->format('d/m/Y H:i') }}</div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <span class="badge text-bg-{{ $pedido->estado === 'ENTREGADO' ? 'success' : 'dark' }}">{{ $estados[$pedido->estado] ?? $pedido->estado }}</span>
                    @if($retrasado)
                        <span class="badge text-bg-danger"><i class="bi bi-clock-history me-1"></i>Retrasado</span>
                    @endif
                </div>
            </div>

            <div class="card-body p-3 p-md-4">
                @if($retrasado)
                    <div class="alert alert-danger small"><i class="bi bi-exclamation-triangle me-1"></i>{{ $esCliente ? 'Tu pedido ha superado el plazo máximo previsto.' : 'El pedido requiere atención. Ha superado el plazo máximo previsto.' }}</div>
                @endif

                <div class="row g-3 mb-4">
                    @unless($esCliente)
                        <div class="col-md-4"><small class="text-muted d-block">Cliente</small><strong>{{ $pedido->cliente }}</strong></div>
                    @endunless

                    <div class="col-md-4"><small class="text-muted d-block">Sucursal</small><strong>{{ $pedido->sucursal }}</strong></div>
                    <div class="col-md-4"><small class="text-muted d-block">Tipo de entrega</small><strong>{{ $domicilio ? 'Entrega a domicilio' : 'Retiro en tienda' }}</strong></div>
                    <div class="col-md-4"><small class="text-muted d-block">Total pagado</small><strong>L {{ number_format($pedido->total ?? 0, 2) }}</strong></div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">{{ $domicilio ? 'Fecha máxima de entrega' : 'Fecha máxima de preparación' }}</small>
                        <strong class="{{ $retrasado ? 'text-danger' : '' }}"><i class="bi bi-calendar-event me-1"></i>{{ $pedido->fecha_limite_entrega ? \Carbon\Carbon::parse($pedido->fecha_limite_entrega)->format('d/m/Y H:i') : 'Sin fecha asignada' }}</strong>
                    </div>

                    @if($domicilio)
                        <div class="col-md-4"><small class="text-muted d-block">Empresa de entrega</small><strong>{{ $pedido->empresa ?? 'Sin asignar' }}</strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Número de guía interno</small><strong class="font-monospace">{{ $pedido->numero_guia ?? 'Pendiente' }}</strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Cargo de entrega</small><strong>L {{ number_format($pedido->costo_envio, 2) }}</strong></div>
                        <div class="col-12"><small class="text-muted d-block">Dirección de entrega</small>{{ $pedido->direccion_detalle }}, {{ $pedido->municipio }}</div>
                    @endif
                </div>

                @if($posicion !== false)
                    <div class="progress mb-3" role="progressbar" aria-valuenow="{{ ($posicion + 1) * 25 }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $retrasado ? 'bg-danger' : ($pedido->estado === 'ENTREGADO' ? 'bg-success' : 'bg-dark') }}" style="width: {{ ($posicion + 1) * 25 }}%"></div>
                    </div>
                    <div class="row g-2 text-center mb-3">
                        @foreach($flujo as $i => $estado)
                            <div class="col-6 col-md-3 small {{ $i <= $posicion ? 'fw-bold text-dark' : 'text-muted' }}">
                                <i class="bi bi-{{ $i <= $posicion ? 'check-circle-fill text-success' : 'circle' }} d-block mb-1"></i>
                                {{ $estados[$estado] }}
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="d-flex gap-2 justify-content-end flex-wrap border-top pt-3">
                    @if($pedido->factura_id && auth()->user()->role?->nombre !== 'Bodeguero')
                        <a href="{{ route('factura.sar', $pedido->factura_id) }}" class="btn btn-outline-dark"><i class="bi bi-receipt me-1"></i>Ver factura</a>
                    @endif

                    @if(!$esCliente && $siguiente && in_array(auth()->user()->role?->nombre,['Administrador','Operador','Bodeguero'],true))
                        <form action="{{ route('pedidos.estado', $pedido->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" value="{{ $siguiente }}">
                            <button class="btn btn-dark"><i class="bi bi-check-circle me-1"></i>{{ $estados[$siguiente] }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="text-center border bg-white py-5">
            <i class="bi bi-box-seam fs-1"></i>
            <h5 class="mt-3">No se encontraron pedidos</h5>
            <a href="{{ route('pedidos.index') }}" class="btn btn-outline-dark mt-2">Limpiar filtros</a>
            @if($esCliente)
                <a href="{{ route('catalogo.index') }}" class="btn btn-dark mt-2">Explorar catálogo</a>
            @endif
        </div>
    @endforelse

    @if($pedidos->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $pedidos->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
