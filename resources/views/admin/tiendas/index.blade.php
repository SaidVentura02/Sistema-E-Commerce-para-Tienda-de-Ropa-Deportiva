@extends('layouts.admin')

@section('title', 'Sucursales')

@section('content')

<link rel="stylesheet" href="{{ asset('css/admin-catalogo.css') }}">

<div id="appTiendas" data-listado="{{ route('admin.tiendas.listado') }}" data-departamentos="{{ route('admin.tiendas.departamentos') }}" data-base="{{ url('admin/tiendas') }}">

    {{-- Encabezado --}}
    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow">
                <span class="eyebrow-bar"></span>GESTIÓN ADMINISTRATIVA
            </div>
            <h1>Sucursales<span>.</span></h1>
            <p>Administra las tiendas y ubicaciones de Sport Center</p>
        </div>
        <button type="button" class="cat-btn-nuevo" id="btnNuevaTienda">
            <i class="bi bi-plus-lg"></i>Nueva sucursal
        </button>
    </div>

    {{-- Notificaciones --}}
    <div id="avisoTiendas" class="d-none" role="alert"></div>

    {{-- Contadores --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Total de sucursales</span>
                    <i class="bi bi-shop fs-4"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalTiendas">0</h2>
            </section>
        </div>
        <div class="col-12 col-md-4">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Sucursales activas</span>
                    <i class="bi bi-check-circle fs-4 text-success"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalActivas">0</h2>
            </section>
        </div>
        <div class="col-12 col-md-4">
            <section class="panel-card p-3 h-100">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Sucursales inactivas</span>
                    <i class="bi bi-power fs-4 text-danger"></i>
                </div>
                <h2 class="mt-2 mb-0" id="totalInactivas">0</h2>
            </section>
        </div>
    </div>

    {{-- Listado de sucursales --}}
    <section class="panel-card catalogo-card">
        <div class="catalogo-toolbar flex-wrap gap-3">
            <div class="cat-buscar flex-grow-1">
                <i class="bi bi-search"></i>
                <input type="search" id="buscarTienda" placeholder="Buscar sucursal..." aria-label="Buscar sucursal">
            </div>
            <div>
                <select class="form-select" id="filtroEstado" aria-label="Filtrar por estado">
                    <option value="todos">Todos los estados</option>
                    <option value="activas">Activas</option>
                    <option value="inactivas">Inactivas</option>
                </select>
            </div>
            <span class="cat-contador" id="contadorTiendas">0 registros</span>
        </div>
        <div class="table-responsive">
            <table class="table cat-tabla align-middle mb-0">
                <thead>
                    <tr>
                        <th>Sucursal</th>
                        <th>RTN</th>
                        <th>Ubicación</th>
                        <th>Teléfono</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaTiendas">
                    <tr>
                        <td colspan="7" class="text-center py-4">Cargando sucursales....</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
@include('admin.tiendas.modales')

@endsection

@push('scripts')
    <script src="{{ asset('js/admin-tiendas.js') }}"></script>
@endpush