@extends('layouts.admin')

@section('title', 'Productos')

@section('content')

<link rel="stylesheet" href="{{ asset('css/admin-catalogo.css') }}">

<div id="appProductos" data-base="{{ url('admin/productos') }}" data-listado="{{ route('admin.productos.listado') }}" data-catalogos="{{ route('admin.productos.catalogos') }}" data-imagen="{{ asset('img/productos/no-disponible.jpg') }}" data-publico="{{ url('productos') }}" data-csrf="{{ csrf_token() }}">

    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow"><span class="eyebrow-bar"></span>GESTIÓN ADMINISTRATIVA</div>
            <h1>Productos<span>.</span></h1>
            <p>Administra el catálogo, variantes y disponibilidad de productos de Sport Center.</p>
        </div>
        <button type="button" class="cat-btn-nuevo" id="btnNuevoProducto"><i class="bi bi-plus-lg"></i>Nuevo producto</button>
    </div>

    <!--alertas del stock-->
    <div id="avisoProductos" class="d-none" role="alert"></div>

    <!--contadores-->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Total de productos</span>
                    <i class="bi bi-box-seam fs-4"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalProductos">0</h2>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Productos activos</span>
                    <i class="bi bi-check-circle fs-4 text-success"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalProductosActivos">0</h2>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Variantes con stock bajo</span>
                    <i class="bi bi-exclamation-triangle fs-4 text-warning"></i>
                </div>
                <h2 class="mt-2 mb-0 text-warning" id="totalVariantesBajas">0</h2>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <span class="text-muted">Variantes agotadas</span>
                    <i class="bi bi-exclamation-circle fs-4 text-danger"></i>
                </div>
                <h2 class="mt-2 mb-0 text-danger" id="totalVariantesAgotadas">0</h2>
            </section>
        </div>
    </div>

    <!--informacino de inventario-->
    <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <i class="bi bi-info-circle me-2"></i>Umbral de inventario crítico: <strong id="umbralStockProductos">—</strong> unidades por variante.
        </div>
        <a href="{{ route('admin.dashboard') }}" class="small text-decoration-none"><i class="bi bi-gear me-1"></i>Configurar umbral</a>
    </div>

    <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div><i class="bi bi-shop me-2"></i>Existencias consultadas: <strong id="alcanceStockProductos">Todas las sucursales</strong></div>
        <a href="{{ route('admin.inventarios.index') }}" class="small text-decoration-none"><i class="bi bi-boxes me-1"></i>Gestionar inventario</a>
    </div>


    <!--lista los productos-->
    <section class="panel-card catalogo-card">
        <div class="catalogo-toolbar flex-wrap gap-3">
            <div class="cat-buscar flex-grow-1">
                <i class="bi bi-search"></i>
                <input type="search" id="buscarProducto" placeholder="Buscar producto..." aria-label="Buscar producto">
            </div>
            <button type="button" class="cat-btn-suave" data-bs-toggle="collapse" data-bs-target="#filtrosProductos" aria-expanded="false" aria-controls="filtrosProductos"><i class="bi bi-funnel me-1"></i>Filtros</button>
            <span class="cat-contador" id="contadorProductos">0 registros</span>
        </div>

        <!--filtros-->
        <div class="collapse" id="filtrosProductos">
            <div class="border-bottom px-3 pb-3">
                <div class="row g-3">
                    <div class="col-6 col-lg-3">
                        <label for="filtroMarca" class="form-label small">Marca</label>
                        <select class="form-select form-select-sm" id="filtroMarca"><option value="">Todas</option></select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label for="filtroCategoria" class="form-label small">Categoría</label>
                        <select class="form-select form-select-sm" id="filtroCategoria"><option value="">Todas</option></select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label for="filtroDisciplina" class="form-label small">Disciplina</label>
                        <select class="form-select form-select-sm" id="filtroDisciplina"><option value="">Todas</option></select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label for="filtroTienda" class="form-label small">Sucursal de inventario</label>
                        <select class="form-select form-select-sm" id="filtroTienda"><option value="">Todas</option></select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label for="filtroGenero" class="form-label small">Género</label>
                        <select class="form-select form-select-sm" id="filtroGenero">
                            <option value="">Todos</option>
                            <option value="Hombre">Hombre</option>
                            <option value="Mujer">Mujer</option>
                            <option value="Unisex">Unisex</option>
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label for="filtroEstadoProducto" class="form-label small">Estado</label>
                        <select class="form-select form-select-sm" id="filtroEstadoProducto">
                            <option value="">Todos</option>
                            <option value="activos">Activos</option>
                            <option value="inactivos">Inactivos</option>
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label for="filtroPrecioProducto" class="form-label small">Precio</label>
                        <select class="form-select form-select-sm" id="filtroPrecioProducto">
                            <option value="">Todos</option>
                            <option value="ofertas">En oferta</option>
                            <option value="normal">Sin oferta</option>
                            <option value="destacados">Destacados</option>
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label for="filtroInventario" class="form-label small">Inventario</label>
                        <select class="form-select form-select-sm" id="filtroInventario">
                            <option value="">Todas las existencias</option>
                            <option value="criticas">Con variantes críticas</option>
                            <option value="agotadas">Con variantes agotadas</option>
                            <option value="bajas">Con variantes de stock bajo</option>
                            <option value="sin_stock">Productos totalmente agotados</option>
                            <option value="disponibles">Sin alertas de inventario</option>
                            <option value="sin_variantes">Sin variantes activas</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="button" class="cat-btn-suave" id="btnLimpiarFiltros"><i class="bi bi-arrow-counterclockwise me-1"></i>Limpiar filtros</button>
                </div>
            </div>
        </div>

        <!--tabla-->
        <div class="table-responsive">
            <table class="table cat-tabla align-middle mb-0">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Marca / Categoría</th>
                        <th>Distribución</th>
                        <th>Precio</th>
                        <th>Existencias</th>
                        <th>Variantes</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaProductos">
                    <tr><td colspan="8" class="text-center py-4">Cargando productos...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

@include('admin.productos.modales')
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js"></script>
<script src="{{ asset('js/admin-productos.js') }}"></script>
@endpush