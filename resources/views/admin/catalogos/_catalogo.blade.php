<link rel="stylesheet" href="{{ asset('css/admin-catalogo.css') }}">

<div id="appCatalogo"
     data-listado="{{ $rutaListado }}"
     data-base="{{ $urlBase }}"
     data-singular="{{ $singular }}"
     data-modo="{{ $modo }}">

    <div class="page-intro d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <div class="eyebrow"><span class="eyebrow-bar"></span> CATÁLOGO MAESTRO</div>
            <h1>{{ $titulo }}<span>.</span></h1>
            <p>{{ $subtitulo }}</p>
        </div>
        <button type="button" class="cat-btn-nuevo" id="btnNuevo">
            <i class="bi bi-plus-lg"></i>{{ $modo === 'colores' ? 'Nuevo' : 'Nueva' }} {{ $singular }}
        </button>
    </div>

    <div id="avisoCatalogo" class="d-none" role="alert"></div>

    <section class="panel-card catalogo-card">
        <div class="catalogo-toolbar">
            <div class="cat-buscar">
                <i class="bi bi-search"></i>
                <input type="search" id="buscar" placeholder="Buscar {{ $singular }}..." aria-label="Buscar {{ $singular }}">
            </div>
            <span class="cat-contador" id="contador">0 registros</span>
        </div>
        <div class="table-responsive">
            <table class="table cat-tabla align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <!--para que solo aplique en tallas: v2 a colores-->
                        @if ($modo === 'tallas')
                            <th>Tipo</th>
                            <th>Orden</th>
                            <th>Stock mínimo</th>
                        @elseif ($modo === 'colores')
                            <th>Código hexadecimal</th>
                        @else
                            <th>{{ $modo === 'activa' ? 'Estado' : 'Descripción' }}</th>
                        @endif
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaCatalogo"></tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade catalogo-modal" id="modalCatalogo" tabindex="-1" aria-labelledby="tituloModalCatalogo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="formCatalogo" novalidate>
            @csrf
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi {{ $icono }}"></i></span>
                <h5 class="modal-title" id="tituloModalCatalogo">{{ $modo === 'colores' ? 'Nuevo' : 'Nueva' }} {{ $singular }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre</label>
                    <!--input adaptado para las tallas-->
                    <input type="text" class="form-control" id="nombre" maxlength="{{ $modo === 'tallas' ? 30 : ($modo === 'colores' ? 50 : 100) }}" required>
                    <div class="invalid-feedback" id="errorNombre"></div>
                </div>
                <!--if adaptado para las tallas-->
                @if ($modo === 'tallas')
                    <div class="mb-3">
                        <label for="tipo" class="form-label">Tipo de talla</label>
                        <select class="form-select" id="tipo" required>
                            <option value="Ropa">Ropa</option>
                            <option value="Calzado">Calzado</option>
                            <option value="Accesorios">Accesorios</option>
                        </select>
                        <div class="invalid-feedback" id="errorTipo"></div>
                    </div>
                    <div class="mb-3">
                        <label for="orden" class="form-label">Orden</label>
                        <input type="number" class="form-control" id="orden" min="0" max="32767" value="0" required>
                        <div class="invalid-feedback" id="errorOrden"></div>
                    </div>
                    <div class="mb-3">
                        <label for="stock_minimo" class="form-label">Stock mínimo</label>
                        <input type="number" class="form-control" id="stock_minimo" min="0" max="2147483647" value="3" required>
                        <div class="invalid-feedback" id="errorStockMinimo"></div>
                        <small class="text-muted">Cantidad mínima para generar alertas de inventario</small>
                    </div>
                @elseif ($modo === 'descripcion')
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" rows="3" maxlength="255"></textarea>
                        <div class="invalid-feedback" id="errorDescripcion"></div>
                    </div>
                @elseif ($modo === 'colores')
                    <div class="mb-3">
                        <label for="codigo_hex" class="form-label">Codigo hexadecimal</label>
                        <div class="d-flex gap-2">
                            <input type="color" class="form-control form-control-color" id="selectorColor" value="#000000" title="Seleccionar color">
                            <input type="text" class="form-control" id="codigo_hex" maxlength="7" placeholder="#000000">
                        </div>
                        <div class="invalid-feedback" id="errorCodigoHex"></div>
                        <small class="text-muted">Selecciona un color o escribe su código hexadecimal</small>
                    </div>
                @else
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="activa" checked>
                        <label class="form-check-label" for="activa">{{ ucfirst($singular) }} activa</label>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn-guardar">Guardar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade catalogo-modal" id="modalEliminar" tabindex="-1" aria-labelledby="tituloModalEliminar" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono peligro"><i class="bi bi-trash3"></i></span>
                <h5 class="modal-title" id="tituloModalEliminar">Eliminar {{ $singular }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">¿Seguro que quieres eliminar {{ $modo === 'colores' ? 'el' : 'la' }}{{ $singular }} <strong id="nombreEliminar"></strong>? Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="cat-btn-peligro" id="btnConfirmarEliminar">Eliminar</button>
            </div>
        </div>
    </div>
</div>