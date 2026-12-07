@extends('layouts.admin')

@section('title', 'Proveedores')

@section('content')

<link rel="stylesheet" href="{{ asset('css/admin-catalogo.css') }}">

<div id="appProveedores" data-listado="{{ route('admin.proveedores.listado') }}" data-departamentos="{{ route('admin.proveedores.departamentos') }}" data-marcas="{{ route('admin.proveedores.marcas.disponibles') }}" data-base="{{ url('admin/proveedores') }}">

    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow">
                <span class="eyebrow-bar"></span>GESTIÓN ADMINISTRATIVA
            </div>
            <h1>Proveedores<span>.</span></h1>
            <p>Administra los proveedores, sus marcas  de Sport Center</p>
        </div>
        <button type="button" class="cat-btn-nuevo" id="btnNuevoProveedor">
            <i class="bi bi-plus-lg"></i>Nuevo proveedor
        </button>
    </div>

    <!--  notificaciones -->
    <div id="avisoProveedores" class="d-none" role="alert"></div>

    <!--  contadores -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Total de proveedores</span>
                    <i class="bi bi-truck fs-4"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalProveedores">0</h2>
            </section>
        </div>
        <div class="col-12 col-md-4">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Proveedores activos</span>
                    <i class="bi bi-check-circle fs-4 text-success"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalActivos">0</h2>
            </section>
        </div>
        <div class="col-12 col-md-4">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Proveedores inactivos</span>
                    <i class="bi bi-power fs-4 text-danger"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalInactivos">0</h2>
            </section>
        </div>
    </div>

    <!--  proveedores -->
    <section class="panel-card catalogo-card">
        <div class="catalogo-toolbar flex-wrap gap-3">
            <div class="cat-buscar flex-grow-1">
                <i class="bi bi-search"></i>
                <input type="search" id="buscarProveedor" placeholder="Buscar proveedor..." aria-label="Buscar proveedor">
            </div>
            <div>
                <select class="form-select" id="filtroEstado" aria-label="Filtrar por estado">
                    <option value="todos">Todos los estados</option>
                    <option value="activos">Activos</option>
                    <option value="inactivos">Inactivos</option>
                </select>
            </div>
            <span class="cat-contador" id="contadorProveedores">0 registros</span>
        </div>
        <div class="table-responsive">
            <table class="table cat-tabla align-middle mb-0">
                <thead>
                    <tr>
                        <th>Proveedor</th>
                        <th>RTN</th>
                        <th>Ubicación</th>
                        <th>Teléfono</th>
                        <th>Marcas</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaProveedores">
                    <tr>
                        <td colspan="8" class="text-center py-4">Cargando proveedores...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

@include('admin.proveedores.modales')
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-proveedores.js') }}"></script>
@endpush