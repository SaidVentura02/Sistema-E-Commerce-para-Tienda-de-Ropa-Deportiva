@extends('layouts.admin')

@section('title', 'Compras')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-catalogo.css') }}">

<div id="appCompras" data-listado="{{ route('admin.compras.listado') }}" data-catalogos="{{ route('admin.compras.catalogos') }}" data-store="{{ route('admin.compras.store') }}" data-show="{{ route('admin.compras.show', ['compra' => '__ID__']) }}" data-update="{{ route('admin.compras.update', ['compra' => '__ID__']) }}" data-anular="{{ route('admin.compras.anular', ['compra' => '__ID__']) }}" data-mercancia="{{ route('admin.compras.mercancia', ['proveedor' => '__ID__']) }}" data-comparar="{{ route('admin.compras.comparar', ['producto' => '__ID__']) }}" data-cuentas-bancarias="{{ route('admin.compras.cuentas-bancarias') }}" data-generar-transferencia="{{ route('admin.compras.generar-transferencia', ['compra' => '__ID__']) }}" data-pagar="{{ route('admin.compras.pagar', ['compra' => '__ID__']) }}" data-recibir="{{ route('admin.compras.recibir', ['compra' => '__ID__']) }}" data-comprobante="{{ route('admin.compras.comprobante', ['compra' => '__ID__']) }}" data-csrf="{{ csrf_token() }}">
    <!--encabezado-->
    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow"><span class="eyebrow-bar"></span>GESTIÓN ADMINISTRATIVA</div>
            <h1>Compras<span>.</span></h1>
            <p>Gestiona las adquisiciones de mercancía, proveedores y recepciones por sucursal</p>
        </div>
        <button type="button" class="cat-btn-nuevo" id="btnNuevaCompra" disabled><i class="bi bi-plus-lg"></i>Nueva compra</button>
    </div>

    <div id="avisoCompras" class="d-none" role="alert" tabindex="-1"></div>

    <!--estadisticas-->
    <div class="row g-3 mb-4">
        @foreach([
            ['id' => 'totalBorradores', 'nombre' => 'Borradores', 'icono' => 'bi-clipboard-list'],
            ['id' => 'totalPendientes', 'nombre' => 'Pendientes de recepción', 'icono' => 'bi-truck'],
            ['id' => 'totalRecibidas', 'nombre' => 'Recibidas', 'icono' => 'bi-box-seam'],
            ['id' => 'totalAnuladas', 'nombre' => 'Anuladas', 'icono' => 'bi-x-circle']
        ] as $indicador)
            <div class="col-6 col-xl-3">
                <section class="panel-card p-3 h-100">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">{{ $indicador['nombre'] }}</span>
                        <i class="bi {{ $indicador['icono'] }} fs-4"></i>
                    </div>
                    <h2 class="mt-2 mb-0" id="{{ $indicador['id'] }}">—</h2>
                </section>
            </div>
        @endforeach
    </div>

    <!--resumen financiero-->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <span class="text-muted">Importe pagado en compras</span>
                        <h2 class="mt-2 mb-1" id="importePagadoCompras">—</h2>
                        <small class="text-muted">No incluye compras históricas simuladas.</small>
                    </div>
                    <i class="bi bi-wallet2 fs-1"></i>
                </div>
            </section>
        </div>
        <div class="col-12 col-lg-4">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <span class="text-muted">Compras históricas</span>
                        <h2 class="mt-2 mb-1" id="totalHistoricas">—</h2>
                        <small class="text-muted">Procedencia del inventario inicial.</small>
                    </div>
                    <i class="bi bi-clock-history fs-1"></i>
                </div>
            </section>
        </div>
    </div>

    <!--listado-->
    <section class="panel-card catalogo-card">
        <div class="p-3 border-bottom">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-1">Registro de compras</h5>
                    <small class="text-muted">Consulta las adquisiciones y su estado de recepción.</small>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnActualizarCompras"><i class="bi bi-arrow-clockwise me-1"></i>Actualizar</button>
            </div>
        </div>

        <!--buscador-->
        <div class="catalogo-toolbar flex-wrap gap-3">
            <div class="cat-buscar flex-grow-1">
                <i class="bi bi-search"></i>
                <input type="search" id="buscarCompras" placeholder="Buscar factura, proveedor, producto o SKU..." aria-label="Buscar compras">
            </div>
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#filtrosCompras"><i class="bi bi-funnel me-1"></i>Filtros</button>
            <span class="cat-contador" id="contadorCompras">0 registros</span>
        </div>

        <!--filtros-->
        <div class="collapse show" id="filtrosCompras">
            <div class="row g-3 p-3 border-bottom">
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="filtroProveedorCompras" class="form-label small fw-semibold">Proveedor</label>
                    <select class="form-select" id="filtroProveedorCompras">
                        <option value="">Todos los proveedores</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="filtroTiendaCompras" class="form-label small fw-semibold">Sucursal</label>
                    <select class="form-select" id="filtroTiendaCompras">
                        <option value="">Todas las sucursales</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="filtroEstadoCompras" class="form-label small fw-semibold">Estado</label>
                    <select class="form-select" id="filtroEstadoCompras">
                        <option value="">Todos los estados</option>
                        <option value="BORRADOR">Borrador</option>
                        <option value="PENDIENTE_RECEPCION">Pendiente de recepción</option>
                        <option value="RECIBIDA">Recibida</option>
                        <option value="ANULADA">Anulada</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="filtroHistoricaCompras" class="form-label small fw-semibold">Tipo de registro</label>
                    <select class="form-select" id="filtroHistoricaCompras">
                        <option value="">Todos los registros</option>
                        <option value="0">Compras comerciales</option>
                        <option value="1">Compras históricas</option>
                    </select>
                </div>
                <div class="col-6 col-md-6 col-xl-4">
                    <label for="filtroDesdeCompras" class="form-label small fw-semibold">Desde</label>
                    <input type="date" class="form-control" id="filtroDesdeCompras">
                </div>
                <div class="col-6 col-md-6 col-xl-4">
                    <label for="filtroHastaCompras" class="form-label small fw-semibold">Hasta</label>
                    <input type="date" class="form-control" id="filtroHastaCompras">
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiarCompras"><i class="bi bi-eraser me-1"></i>Limpiar filtros</button>
                </div>
            </div>
        </div>

        <!--tabla-->
        <div class="table-responsive">
            <table class="table cat-tabla align-middle mb-0">
                <thead>
                    <tr>
                        <th>Factura</th>
                        <th>Proveedor</th>
                        <th>Sucursal</th>
                        <th>Fecha</th>
                        <th class="text-center">Unidades</th>
                        <th class="text-end">Total</th>
                        <th>Pago</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaCompras">
                    <tr><td colspan="9" class="text-center py-5 text-muted">Cargando registro de compras...</td></tr>
                </tbody>
            </table>
        </div>

        <!--paginacion-->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
            <small class="text-muted" id="paginaCompras">Página 1 de 1</small>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" id="btnComprasAnterior" disabled><i class="bi bi-chevron-left"></i> Anterior</button>
                <button type="button" class="btn btn-outline-secondary" id="btnComprasSiguiente" disabled>Siguiente <i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
        </section>

    @include('admin.compras.modales')
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-compras.js') }}"></script>
@endpush