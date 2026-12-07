<div class="modal fade catalogo-modal" id="modalProveedor" tabindex="-1" aria-labelledby="tituloModalProveedor" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="formProveedor" novalidate>
            @csrf
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-truck"></i></span>
                <h5 class="modal-title" id="tituloModalProveedor">Nuevo proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="errorFormularioProveedor" class="alert alert-danger d-none"></div>
                <h6 class="fw-bold mb-3"><i class="bi bi-building me-2"></i>Información general</h6>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="nombre" class="form-label">Nombre del proveedor *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" maxlength="150" required>
                        <div class="invalid-feedback" id="error_nombre"></div>
                    </div>
                    <div class="col-md-4">
                        <label for="rtn" class="form-label">RTN *</label>
                        <input type="text" class="form-control" id="rtn" name="rtn" maxlength="14" inputmode="numeric" placeholder="14 dígitos" required>
                        <div class="invalid-feedback" id="error_rtn"></div>
                    </div>
                </div>
                <hr class="my-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt me-2"></i>Ubicación geográfica</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="departamento_id" class="form-label">Departamento *</label>
                        <select class="form-select" id="departamento_id" name="departamento_id" required>
                            <option value="">Seleccione un departamento</option>
                        </select>
                        <div class="invalid-feedback" id="error_departamento_id"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="municipio_id" class="form-label">Municipio *</label>
                        <select class="form-select" id="municipio_id" name="municipio_id" required disabled>
                            <option value="">Seleccione un departamento primero</option>
                        </select>
                        <div class="invalid-feedback" id="error_municipio_id"></div>
                    </div>
                    <div class="col-12">
                        <label for="direccion" class="form-label">Dirección exacta</label>
                        <textarea class="form-control" id="direccion" name="direccion" rows="3" maxlength="255"></textarea>
                        <div class="invalid-feedback" id="error_direccion"></div>
                    </div>
                </div>
                <hr class="my-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-telephone me-2"></i>Información de contacto</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="tel" class="form-control" id="telefono" name="telefono" maxlength="20">
                        <div class="invalid-feedback" id="error_telefono"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="correo" name="correo" maxlength="150">
                        <div class="invalid-feedback" id="error_correo"></div>
                    </div>
                </div>
                <small class="text-muted d-block mt-3">Los campos marcados con * son obligatorios.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn-guardar" id="btnGuardarProveedor"><i class="bi bi-check-lg"></i>Guardar proveedor</button>
            </div>
        </form>
    </div>
</div>

<!--detalles (modal)-->
<div class="modal fade catalogo-modal" id="modalDetalleProveedor" tabindex="-1" aria-labelledby="tituloDetalleProveedor" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-building"></i></span>
                <h5 class="modal-title" id="tituloDetalleProveedor">Detalles del proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3" id="detalleProveedor"></div>
                <hr class="my-4">
                <h6 class="fw-bold"><i class="bi bi-tags me-2"></i>Marcas distribuidas</h6>
                <div class="d-flex flex-wrap gap-2" id="detalleMarcasProveedor"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL DE CAMBIO DE ESTADO --}}
<div class="modal fade catalogo-modal" id="modalEstadoProveedor" tabindex="-1" aria-labelledby="tituloEstadoProveedor" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-power"></i></span>
                <h5 class="modal-title" id="tituloEstadoProveedor">Cambiar estado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="errorEstadoProveedor" class="alert alert-danger d-none"></div>
                <p id="mensajeEstadoProveedor"></p>
                <small class="text-muted">Esta acción no elimina los registros ni las relaciones comerciales del proveedor.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="cat-btn-guardar" id="btnConfirmarEstadoProveedor">Confirmar</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL DE ADMINISTRACIÓN DE MARCAS --}}
<div class="modal fade catalogo-modal" id="modalMarcasProveedor" tabindex="-1" aria-labelledby="tituloMarcasProveedor" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="formMarcasProveedor">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-tags"></i></span>
                <h5 class="modal-title" id="tituloMarcasProveedor">Marcas del proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="errorMarcasProveedor" class="alert alert-danger d-none"></div>
                <p class="fw-bold" id="nombreMarcasProveedor"></p>
                <p class="text-muted">Selecciona las marcas que distribuye este proveedor.</p>
                <div class="cat-buscar mb-3">
                    <i class="bi bi-search"></i>
                    <input type="search" id="buscarMarcaProveedor" placeholder="Buscar marca...">
                </div>
                <div class="row g-3" id="listaMarcasProveedor"></div>
                <small class="text-muted d-block mt-3">Para retirar una marca, primero debes desactivar sus productos asociados al proveedor.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn-guardar"><i class="bi bi-check-lg"></i>Guardar marcas</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL DE PRODUCTOS Y COSTOS COMERCIALES --}}
<div class="modal fade catalogo-modal" id="modalProductosProveedor" tabindex="-1" aria-labelledby="tituloProductosProveedor" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-box-seam"></i></span>
                <h5 class="modal-title" id="tituloProductosProveedor">Productos del proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="errorProductosProveedor" class="alert alert-danger d-none"></div>
                <h6 class="fw-bold" id="nombreProductosProveedor"></h6>
                <p class="text-muted">Administra los productos que suministra y sus costos de referencia.</p>
                <form class="border rounded-3 p-3 mb-4" id="formProductoProveedor" novalidate>
                    <h6 class="fw-bold mb-3">Información comercial</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="producto_id" class="form-label">Producto *</label>
                            <select class="form-select" id="producto_id" name="producto_id" required>
                                <option value="">Seleccione un producto</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="costo_referencia" class="form-label">Costo de referencia (L)</label>
                            <input type="number" class="form-control" id="costo_referencia" name="costo_referencia" min="0" max="9999999999.99" step="0.01">
                        </div>
                        <div class="col-md-3">
                            <label for="codigo_proveedor" class="form-label">Código del proveedor</label>
                            <input type="text" class="form-control" id="codigo_proveedor" name="codigo_proveedor" maxlength="80">
                        </div>
                    </div>
                    <small class="text-muted d-block mt-3">Guardar una oferta comercial la dejará activa.</small>
                    <div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
                        <button type="button" class="cat-btn-suave" id="btnLimpiarProductoProveedor">Limpiar</button>
                        <button type="submit" class="cat-btn-guardar"><i class="bi bi-check-lg"></i>Guardar producto</button>
                    </div>
                </form>
                <div class="cat-buscar mb-3">
                    <i class="bi bi-search"></i>
                    <input type="search" id="buscarProductoProveedor" placeholder="Buscar producto asociado...">
                </div>
                <div class="table-responsive">
                    <table class="table cat-tabla align-middle">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Marca</th>
                                <th>Costo</th>
                                <th>Precio de venta</th>
                                <th>Código</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaProductosProveedor"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL DE COMPARACIÓN DE COSTOS --}}
<div class="modal fade catalogo-modal" id="modalCompararCostos" tabindex="-1" aria-labelledby="tituloCompararCostos" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-bar-chart"></i></span>
                <h5 class="modal-title" id="tituloCompararCostos">Comparar costos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold" id="nombreProductoComparar"></h6>
                <p class="text-muted" id="precioProductoComparar"></p>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>Solo se incluyen proveedores y ofertas comerciales activas con un costo registrado.
                </div>
                <div class="table-responsive">
                    <table class="table cat-tabla align-middle">
                        <thead>
                            <tr>
                                <th>Proveedor</th>
                                <th>Costo de referencia</th>
                                <th>Diferencia respecto al menor costo</th>
                            </tr>
                        </thead>
                        <tbody id="tablaCompararCostos"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" id="btnVolverProductosProveedor"><i class="bi bi-arrow-left"></i>Volver a productos</button>
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>