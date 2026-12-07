@extends('layouts.admin')

@section('title', 'Inventario')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-catalogo.css') }}">

<div id="appInventarios" data-listado="{{ route('admin.inventarios.listado') }}" data-movimientos="{{ route('admin.inventarios.movimientos') }}" data-base="{{ url('admin/inventarios') }}" data-csrf="{{ csrf_token() }}">

    <!--Header-->
    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow"><span class="eyebrow-bar"></span>GESTIÓN ADMINISTRATIVA</div>
            <h1>Inventario<span>.</span></h1>
            <p>Controla las existencias y distribución de mercancía entre sucursales</p>
        </div>
        <button type="button" class="cat-btn-nuevo" id="btnActualizarInventario"><i class="bi bi-arrow-clockwise"></i>Actualizar inventario</button>
    </div>

    <div id="avisoInventarios" class="d-none" role="alert"></div>

    <!--estadisticas-->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Unidades totales</span>
                    <i class="bi bi-boxes fs-4"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalUnidades">0</h2>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Variantes registradas</span>
                    <i class="bi bi-box-seam fs-4"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalVariantes">0</h2>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Sucursales activas</span>
                    <i class="bi bi-shop fs-4"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalSucursales">0</h2>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Movimientos</span>
                    <i class="bi bi-clock-history fs-4"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalMovimientos">0</h2>
            </section>
        </div>
    </div>

    <!--Pestanas de inventario-->
    <ul class="nav nav-tabs mb-4" id="pestanasInventario" role="tablist">
        <li class="nav-item" role="presentation">
            <button type="button" class="nav-link active text-dark fw-semibold" id="tabExistenciasInventario" data-bs-toggle="tab" data-bs-target="#panelExistenciasInventario" role="tab" aria-controls="panelExistenciasInventario" aria-selected="true"><i class="bi bi-boxes me-2"></i>Existencias</button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" class="nav-link text-dark fw-semibold" id="tabHistorialInventario" data-bs-toggle="tab" data-bs-target="#panelHistorialInventario" role="tab" aria-controls="panelHistorialInventario" aria-selected="false"><i class="bi bi-clock-history me-2"></i>Historial de movimientos</button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="panelExistenciasInventario" role="tabpanel" aria-labelledby="tabExistenciasInventario">

        <!--Distribucion por sucursal-->
        <section class="panel-card p-3 mb-4">
            <h5 class="mb-3"><i class="bi bi-pie-chart me-2"></i>Distribución de existencias</h5>
            <div id="distribucionInventario">
                <p class="text-muted">Cargando distribución...</p>
            </div>
        </section>

        <!--lista-->
        <section class="panel-card catalogo-card">
            <div class="p-3 border-bottom">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">Existencias por variante</h5>
                    <span class="text-muted small">Stock mínimo: <strong id="umbralInventario">0</strong> unidades</span>
                </div>
            </div>

            <div class="catalogo-toolbar flex-wrap gap-3">
                <div class="cat-buscar flex-grow-1">
                    <i class="bi bi-search"></i>
                    <input type="search" id="buscarInventario" placeholder="Buscar producto, SKU, marca, talla o color..." aria-label="Buscar inventario">
                </div>
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#filtrosInventario"><i class="bi bi-funnel me-1"></i>Filtros</button>
                <span class="cat-contador" id="contadorInventario">0 registros</span>
            </div>

            <!--filtros-->
            <div class="collapse show" id="filtrosInventario">
                <div class="row g-3 p-3 border-bottom">
                    <div class="col-12 col-md-4">
                        <label for="filtroTiendaInventario" class="form-label small fw-semibold">Sucursal</label>
                        <select class="form-select" id="filtroTiendaInventario">
                            <option value="">Todas las sucursales</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="filtroStockInventario" class="form-label small fw-semibold">Existencias</label>
                        <select class="form-select" id="filtroStockInventario">
                            <option value="">Todos los estados</option>
                            <option value="disponible">Disponible</option>
                            <option value="critico">Inventario crítico</option>
                            <option value="bajo">Stock bajo</option>
                            <option value="agotado">Agotado</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="filtroMarcaInventario" class="form-label small fw-semibold">Marca</label>
                        <select class="form-select" id="filtroMarcaInventario">
                            <option value="">Todas las marcas</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiarInventario"><i class="bi bi-eraser me-1"></i>Limpiar filtros</button>
                    </div>
                </div>
            </div>

            <!--tabla-->
            <div class="table-responsive">
                <table class="table cat-tabla align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>SKU</th>
                            <th>Talla</th>
                            <th>Color</th>
                            <th>Sucursal</th>
                            <th>Existencias</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaInventario">
                        <tr><td colspan="8" class="text-center py-4">Cargando inventario...</td></tr>
                    </tbody>
                </table>
            </div>

            <!--paginar-->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
                <small class="text-muted" id="paginaInventario"></small>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" id="btnInventarioAnterior"><i class="bi bi-chevron-left"></i> Anterior</button>
                    <button type="button" class="btn btn-outline-secondary" id="btnInventarioSiguiente">Siguiente <i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </section>

     </div>

        <div class="tab-pane fade" id="panelHistorialInventario" role="tabpanel" aria-labelledby="tabHistorialInventario">
            @include('admin.inventarios.historial')
        </div>
    </div>

    @include('admin.inventarios.modales')
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-inventarios.js') }}"></script>
@endpush