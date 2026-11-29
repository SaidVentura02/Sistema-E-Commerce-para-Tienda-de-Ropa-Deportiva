@extends('layouts.admin')

@section('title', 'Marcas')

@section('content')
    <div id="appMarcas" data-listado="{{ route('admin.marcas.listado') }}" data-base="{{ url('admin/marcas') }}">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h1 class="h3 mb-0">Marcas</h1>
                <p class="text-secondary mb-0">Catálogo maestro de marcas de la tienda.</p>
            </div>
            <button type="button" class="btn btn-dark" id="btnNuevaMarca">
                <i class="bi bi-plus-lg"></i> Nueva marca
            </button>
        </div>

        <div id="avisoMarcas" class="alert d-none" role="alert"></div>

        <section class="panel-card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaMarcas"></tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="modal fade" id="modalMarca" tabindex="-1" aria-labelledby="tituloModalMarca" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="formMarca" novalidate>
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalMarca">Nueva marca</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" maxlength="100" required>
                        <div class="invalid-feedback" id="errorNombre"></div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="activa" checked>
                        <label class="form-check-label" for="activa">Marca activa</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="tituloModalEliminar" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalEliminar">Eliminar marca</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    ¿Seguro que quieres eliminar la marca <strong id="nombreEliminar"></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">Eliminar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-marcas.js') }}"></script>
@endpush