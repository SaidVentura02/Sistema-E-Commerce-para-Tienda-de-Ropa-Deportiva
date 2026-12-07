<section class="panel-card catalogo-card">
    <div class="p-3 border-bottom">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1"><i class="bi bi-clock-history me-2"></i>Historial de movimientos</h5>
                <small class="text-muted">Consulta las operaciones realizadas sobre las existencias de cada sucursal.</small>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnActualizarHistorial"><i class="bi bi-arrow-clockwise me-1"></i>Actualizar historial</button>
        </div>
    </div>

    <div class="px-3 pt-3">
        <div id="avisoHistorial" class="alert d-none" role="alert" tabindex="-1"></div>
        <div id="varianteHistorialSeleccionada" class="alert alert-light border d-none align-items-center justify-content-between flex-wrap gap-2">
            <div><i class="bi bi-box-seam me-2"></i><strong>Historial de variante:</strong> <span id="nombreVarianteHistorial"></span></div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnQuitarVarianteHistorial"><i class="bi bi-x-lg me-1"></i>Ver todas</button>
        </div>
    </div>

    <div class="catalogo-toolbar flex-wrap gap-3">
        <div class="cat-buscar flex-grow-1">
            <i class="bi bi-search"></i>
            <input type="search" id="buscarHistorial" maxlength="150" placeholder="Buscar producto, SKU, referencia o motivo..." aria-label="Buscar movimientos">
        </div>
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#filtrosHistorial"><i class="bi bi-funnel me-1"></i>Filtros</button>
        <span class="cat-contador" id="contadorHistorial">0 movimientos</span>
    </div>

    <!--Filtros del historial-->
    <div class="collapse show" id="filtrosHistorial">
        <div class="row g-3 p-3 border-bottom">
            <div class="col-12 col-md-6 col-xl-3">
                <label class="form-label small fw-semibold" for="filtroTiendaHistorial">Sucursal</label>
                <select class="form-select" id="filtroTiendaHistorial">
                    <option value="">Todas las sucursales</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <label class="form-label small fw-semibold" for="filtroTipoHistorial">Tipo de movimiento</label>
                <select class="form-select" id="filtroTipoHistorial">
                    <option value="">Todos los movimientos</option>
                    <option value="COMPRA">Compra a proveedor</option>
                    <option value="VENTA">Venta</option>
                    <option value="AJUSTE">Ajuste de existencias</option>
                    <option value="SALIDA">Salida de mercancía</option>
                    <option value="TRASLADO">Traslado entre sucursales</option>
                    <option value="GARANTIA">Cambio por garantía</option>
                </select>
            </div>
            <div class="col-6 col-xl-3">
                <label class="form-label small fw-semibold" for="filtroDesdeHistorial">Desde</label>
                <input type="date" class="form-control" id="filtroDesdeHistorial">
            </div>
            <div class="col-6 col-xl-3">
                <label class="form-label small fw-semibold" for="filtroHastaHistorial">Hasta</label>
                <input type="date" class="form-control" id="filtroHastaHistorial">
            </div>
            <div class="col-12 d-flex justify-content-end">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiarHistorial"><i class="bi bi-eraser me-1"></i>Limpiar filtros</button>
            </div>
        </div>
    </div>

    <!--Tabla de movimientos-->
    <div class="table-responsive">
        <table class="table cat-tabla align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Sucursal</th>
                    <th>Movimiento</th>
                    <th>Cantidad</th>
                    <th>Anterior</th>
                    <th>Posterior</th>
                    <th>Responsable</th>
                    <th class="text-end">Detalle</th>
                </tr>
            </thead>
            <tbody id="tablaHistorial">
                <tr><td colspan="9" class="text-center text-muted py-4">Cargando movimientos...</td></tr>
            </tbody>
        </table>
    </div>

    <!--Paginacion-->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
        <small class="text-muted" id="paginaHistorial"></small>
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-secondary" id="btnHistorialAnterior" disabled><i class="bi bi-chevron-left"></i> Anterior</button>
            <button type="button" class="btn btn-outline-secondary" id="btnHistorialSiguiente" disabled>Siguiente <i class="bi bi-chevron-right"></i></button>
        </div>
    </div>
</section>