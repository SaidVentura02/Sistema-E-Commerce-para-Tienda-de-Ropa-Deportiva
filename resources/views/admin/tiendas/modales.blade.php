{{-- MODAL DE REGISTRO Y EDICIÓN --}}
<div class="modal fade catalogo-modal" id="modalTienda" tabindex="-1" aria-labelledby="tituloModalTienda" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="formTienda" novalidate>
            @csrf
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-shop"></i></span>
                <h5 class="modal-title" id="tituloModalTienda">Nueva sucursal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div id="errorFormularioTienda" class="alert alert-danger d-none"></div>
                <h6 class="fw-bold mb-3"><i class="bi bi-building me-2"></i>Información general</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nombre" class="form-label">Nombre de la sucursal *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" required>
                        <div class="invalid-feedback" id="error_nombre"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="razon_social" class="form-label">Razón social </label>
                        <input type="text" class="form-control" id="razon_social" name="razon_social" maxlength="150">
                        <div class="invalid-feedback" id="error_razon_social"></div>
                    </div>
                </div>
                <hr class="my-4">
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-receipt me-2"></i>Información fiscal</h6>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="rtn" class="form-label">RTN *</label>
                        <input type="text" class="form-control" id="rtn" name="rtn" maxlength="14" inputmode="numeric" placeholder="14 dígitos" required>
                        <div class="invalid-feedback" id="error_rtn"></div>
                    </div>
                    <div class="col-md-4">
                        <label for="codigo_establecimiento" class="form-label">Código de establecimiento *</label>
                        <input type="text" class="form-control" id="codigo_establecimiento" name="codigo_establecimiento" maxlength="3" inputmode="numeric" value="000" required>
                        <div class="invalid-feedback" id="error_codigo_establecimiento"></div>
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
                        <label for="direccion" class="form-label">Dirección exacta *</label>
                        <textarea class="form-control" id="direccion" name="direccion" rows="3" maxlength="1000" required></textarea>
                        <div class="invalid-feedback" id="error_direccion"></div>
                    </div>
                </div>
                <hr class="my-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-telephone me-2"></i>Información de contacto</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="telefono" class="form-label">Teléfono </label>
                        <input type="tel" class="form-control" id="telefono" name="telefono" maxlength="20">
                        <div class="invalid-feedback" id="error_telefono"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="correo" name="correo" maxlength="150">
                        <div class="invalid-feedback" id="error_correo"></div>
                    </div>
                </div>
                <small class="text-muted d-block mt-3">Los campos marcados con * son obligatorios</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave"data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn-guardar" id="btnGuardarTienda">
                    <i class="bi bi-check-lg"></i>Guardar sucursal
                </button>
            </div>
        </form>
    </div>
</div>


{{-- MODAL DE DETALLES --}}
<div class="modal fade catalogo-modal" id="modalDetalleTienda" tabindex="-1" aria-labelledby="tituloDetalleTienda" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-building"></i></span>
                <h5 class="modal-title" id="tituloDetalleTienda">Detalles de la sucursal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0" id="detalleTienda"></dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL DE PRODUCTOS --}}
<div class="modal fade catalogo-modal" id="modalProductosTienda" tabindex="-1" aria-labelledby="tituloProductosTienda" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-box-seam"></i></span>
                <h5 class="modal-title" id="tituloProductosTienda">Productos de la sucursal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar">
                </button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold" id="nombreTiendaProductos"></h6>
                <p class="text-muted" id="cantidadProductosTienda"></p>
                <div class="table-responsive">
                    <table class="table cat-tabla align-middle">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody id="tablaProductosTienda"></tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>


{{-- MODAL DE CAMBIO DE ESTADO --}}
<div class="modal fade catalogo-modal" id="modalEstadoTienda" tabindex="-1" aria-labelledby="tituloEstadoTienda" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="cat-modal-icono"><i class="bi bi-power"></i></span>
                <h5 class="modal-title" id="tituloEstadoTienda">Cambiar estado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeEstadoTienda"></p>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Esta operación no eliminará los productos
                    ni el historial de la sucursal
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btnConfirmarEstado">Confirmar </button>
            </div>
        </div>
    </div>
</div>