{{-- Modal de registro y edición --}}
<div class="modal fade catalogo-modal" id="modalProducto" tabindex="-1" aria-labelledby="tituloModalProducto" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content d-flex flex-column" id="formProducto">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalProducto">Nuevo producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body overflow-auto">
                    <input type="hidden" id="productoId">
                    <div id="erroresProducto" class="alert alert-danger d-none" role="alert"></div>

                    <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Información general</h6>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="productoNombre" class="form-label">Nombre del producto <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="productoNombre" name="nombre" maxlength="150" required>
                        </div>
                        <div class="col-12">
                            <label for="productoDescripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="productoDescripcion" name="descripcion" rows="3" maxlength="5000"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="productoMarca" class="form-label">Marca <span class="text-danger">*</span></label>
                            <select class="form-select" id="productoMarca" name="marca_id" required><option value="">Seleccione una marca</option></select>
                        </div>
                        <div class="col-md-6">
                            <label for="productoCategoria" class="form-label">Categoría <span class="text-danger">*</span></label>
                            <select class="form-select" id="productoCategoria" name="categoria_id" required><option value="">Seleccione una categoría</option></select>
                        </div>
                        <div class="col-md-6">
                            <label for="productoDisciplina" class="form-label">Disciplina <span class="text-danger">*</span></label>
                            <select class="form-select" id="productoDisciplina" name="disciplina_id" required><option value="">Seleccione una disciplina</option></select>
                        </div>
                        <div class="col-md-6">
                            <label for="productoGenero" class="form-label">Género <span class="text-danger">*</span></label>
                            <select class="form-select" id="productoGenero" name="genero" required>
                                <option value="">Seleccione un género</option>
                                <option value="Hombre">Hombre</option>
                                <option value="Mujer">Mujer</option>
                                <option value="Unisex">Unisex</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="productoTienda" class="form-label">Sucursal <span class="text-danger">*</span></label>
                            <select class="form-select" id="productoTienda" name="tienda_id" required><option value="">Seleccione una sucursal</option></select>
                            <small class="text-muted d-none" id="notaSucursalProducto">Los traslados de existencias se gestionarán desde inventario.</small>
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-cash-stack me-2"></i>Información comercial</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="productoPrecio" class="form-label">Precio normal <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">L</span>
                                <input type="number" class="form-control" id="productoPrecio" name="precio" min="0.01" max="99999999.99" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="productoOferta" class="form-label">Precio de oferta</label>
                            <div class="input-group">
                                <span class="input-group-text">L</span>
                                <input type="number" class="form-control" id="productoOferta" name="precio_oferta" min="0.01" max="99999999.99" step="0.01">
                            </div>
                            <small class="text-muted">Dejar vacío si no tiene oferta.</small>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="productoDestacado" name="destacado" value="1">
                                <label class="form-check-label" for="productoDestacado">Producto destacado</label>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0" id="notaNuevoProducto">
                        <i class="bi bi-info-circle me-2"></i>Los productos nuevos se registran como inactivos. Podrá agregar variantes, imágenes, modelos 3D y proveedores después de guardarlos.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="cat-btn-guardar" id="btnGuardarProducto"><i class="bi bi-check-lg me-1"></i>Guardar producto</button>
                </div>
        </form>
    </div>
</div>

{{-- Modal de detalles --}}
<div class="modal fade catalogo-modal" id="modalDetalleProducto" tabindex="-1" aria-labelledby="tituloDetalleProducto" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloDetalleProducto">Detalles del producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="ratio ratio-1x1 border rounded-3 bg-light overflow-hidden">
                            <img id="detalleImagenProducto" class="img-fluid object-fit-contain p-2" alt="Imagen del producto">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h4 class="fw-bold mb-2" id="detalleNombreProducto">—</h4>
                        <div class="d-flex flex-wrap gap-2 mb-3" id="detalleEtiquetasProducto"></div>
                        <p class="text-muted mb-3" id="detalleDescripcionProducto">—</p>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <h3 class="fw-bold mb-0" id="detallePrecioProducto">—</h3>
                            <span class="text-muted text-decoration-line-through" id="detallePrecioAnterior"></span>
                            <span class="badge text-bg-success d-none" id="detalleDescuentoProducto"></span>
                        </div>
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-tag me-2"></i>Clasificación del producto</h6>
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <small class="text-muted d-block">Marca</small>
                        <strong id="detalleMarcaProducto">—</strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-muted d-block">Categoría</small>
                        <strong id="detalleCategoriaProducto">—</strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-muted d-block">Disciplina</small>
                        <strong id="detalleDisciplinaProducto">—</strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-muted d-block">Género</small>
                        <strong id="detalleGeneroProducto">—</strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-muted d-block">Inventario consultado</small>
                        <strong id="detalleTiendaProducto">—</strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-muted d-block">Modelo 3D</small>
                        <strong id="detalleModeloProducto">—</strong>
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-box-seam me-2"></i>Resumen de inventario</h6>
                <div class="row g-3">
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Existencias</small>
                            <h4 class="mb-0 mt-2" id="detalleStockProducto">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Variantes activas</small>
                            <h4 class="mb-0 mt-2" id="detalleVariantesProducto">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Agotadas</small>
                            <h4 class="mb-0 mt-2 text-danger" id="detalleAgotadasProducto">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Stock bajo</small>
                            <h4 class="mb-0 mt-2 text-warning" id="detalleBajasProducto">0</h4>
                        </div>
                    </div>
                </div>

                <hr class="my-4">
                <div class="row g-3">
                    <div class="col-6">
                        <small class="text-muted d-block">Proveedores asociados</small>
                        <strong id="detalleProveedoresProducto">0</strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Fecha de registro</small>
                        <strong id="detalleFechaProducto">—</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a class="cat-btn-suave text-decoration-none d-none" id="detalleVerCatalogo" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-1"></i>Ver en catálogo</a>
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal de cambio de estado --}}
<div class="modal fade catalogo-modal" id="modalEstadoProducto" tabindex="-1" aria-labelledby="tituloEstadoProducto" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="formEstadoProducto">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloEstadoProducto">Cambiar estado del producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="estadoProductoId">
                    <input type="hidden" id="nuevoEstadoProducto">
                    <div id="erroresEstadoProducto" class="alert alert-danger d-none" role="alert"></div>
                    <div class="text-center mb-3">
                        <i class="bi bi-power display-5" id="iconoEstadoProducto"></i>
                    </div>
                    <h5 class="text-center fw-bold" id="nombreEstadoProducto">—</h5>
                    <p class="text-center text-muted" id="mensajeEstadoProducto"></p>
                    <div class="alert alert-light border mb-0" id="notaEstadoProducto"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="cat-btn-guardar" id="btnConfirmarEstadoProducto">Confirmar</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal de variantes --}}
<div class="modal fade catalogo-modal" id="modalVariantesProducto" tabindex="-1" aria-labelledby="tituloVariantesProducto" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloVariantesProducto"><i class="bi bi-layers me-2"></i>Variantes del producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="variantesProductoId">
                <h5 class="fw-bold mb-3" id="nombreProductoVariantes">—</h5>
                <div id="avisoVariantes" class="d-none" role="alert"></div>

                {{-- Resumen de inventario --}}
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Variantes registradas</small>
                            <h4 class="mt-2 mb-0" id="totalVariantesModal">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Existencias activas</small>
                            <h4 class="mt-2 mb-0" id="stockVariantesModal">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Variantes agotadas</small>
                            <h4 class="mt-2 mb-0 text-danger" id="agotadasVariantesModal">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Variantes con stock bajo</small>
                            <h4 class="mt-2 mb-0 text-warning" id="bajasVariantesModal">0</h4>
                        </div>
                    </div>
                </div>

                {{-- Formulario de variantes --}}
                <div class="border rounded-3 p-3 mb-4">
                    <h6 class="fw-bold mb-3" id="tituloFormVariante"><i class="bi bi-plus-circle me-2"></i>Nueva variante</h6>
                    <form id="formVariante">
                        <input type="hidden" id="varianteId">
                        <div id="erroresVariante" class="alert alert-danger d-none" role="alert"></div>
                        <div class="row g-3">
                            <div class="col-6 col-lg-3">
                                <label for="varianteTalla" class="form-label">Talla <span class="text-danger">*</span></label>
                                <select class="form-select" id="varianteTalla" name="talla_id" required><option value="">Seleccione una talla</option></select>
                            </div>
                            <div class="col-6 col-lg-3">
                                <label for="varianteColor" class="form-label">Color <span class="text-danger">*</span></label>
                                <select class="form-select" id="varianteColor" name="color_id" required><option value="">Seleccione un color</option></select>
                            </div>
                            <div class="col-6 col-lg-3">
                                <label for="varianteSku" class="form-label">SKU <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="varianteSku" name="sku" maxlength="60" required>
                            </div>
                            <div class="col-6 col-lg-3">
                                <label for="varianteCodigoBarras" class="form-label">Código de barras</label>
                                <input type="text" class="form-control" id="varianteCodigoBarras" name="codigo_barras" maxlength="80">
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-3">
                            <small class="text-muted" id="notaFormVariante"><i class="bi bi-info-circle me-1"></i>Las variantes nuevas comienzan con 0 unidades.</small>
                            <div class="d-flex gap-2">
                                <button type="button" class="cat-btn-suave d-none" id="btnCancelarEdicionVariante">Cancelar edición</button>
                                <button type="submit" class="cat-btn-guardar" id="btnGuardarVariante"><i class="bi bi-plus-lg me-1"></i>Registrar variante</button>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Filtros y listado --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">Variantes registradas</h6>
                        <small class="text-muted">Umbral de alerta: <strong id="umbralVariantesModal">—</strong> unidades.</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <input type="search" class="form-control form-control-sm w-auto" id="buscarVariante" placeholder="Buscar variante..." aria-label="Buscar variante">
                        <select class="form-select form-select-sm w-auto" id="filtroSucursalVariantes" aria-label="Sucursal de inventario">
                            <option value="">Todas las sucursales</option>
                        </select>
                        <select class="form-select form-select-sm w-auto" id="filtroVariantesModal" aria-label="Filtrar variantes">
                            <option value="">Todas las variantes</option>
                            <option value="criticas">Variantes críticas</option>
                            <option value="agotada">Agotadas</option>
                            <option value="bajo">Stock bajo</option>
                            <option value="disponible">Sin alertas</option>
                            <option value="inactiva">Inactivas</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table cat-tabla align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Talla</th>
                                <th>Color</th>
                                <th>SKU</th>
                                <th>Código de barras</th>
                                <th>Stock</th>
                                <th>Alerta</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaVariantesProducto">
                            <tr><td colspan="8" class="text-center py-3">Cargando variantes...</td></tr>
                        </tbody>
                    </table>
                </div>
                <small class="text-muted d-block mt-3" id="contadorVariantesModal">0 variantes</small>

                {{-- Confirmación de estado de variante --}}
                <div class="border rounded-3 p-3 mt-3 d-none" id="confirmacionEstadoVariante">
                    <form id="formEstadoVariante">
                        <input type="hidden" id="estadoVarianteId">
                        <input type="hidden" id="nuevoEstadoVariante">
                        <h6 class="fw-bold" id="tituloEstadoVariante">Cambiar estado</h6>
                        <p class="text-muted small" id="mensajeEstadoVariante"></p>
                        <div id="erroresEstadoVariante" class="alert alert-danger d-none" role="alert"></div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="cat-btn-suave" id="btnCancelarEstadoVariante">Cancelar</button>
                            <button type="submit" class="cat-btn-guardar" id="btnConfirmarEstadoVariante">Confirmar</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal multimedia --}}
<div class="modal fade catalogo-modal" id="modalMultimediaProducto" tabindex="-1" aria-labelledby="tituloMultimediaProducto" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloMultimediaProducto"><i class="bi bi-images me-2"></i>Archivos multimedia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="multimediaProductoId">
                <h5 class="fw-bold mb-3" id="nombreProductoMultimedia">—</h5>
                <div id="avisoMultimedia" class="d-none" role="alert"></div>

                <div class="row g-4">
                    {{-- Imagen principal --}}
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-image me-2"></i>Imagen principal</h6>
                            <div class="ratio ratio-4x3 border rounded-3 bg-light overflow-hidden mb-3">
                                <img class="img-fluid object-fit-contain p-2" id="vistaPreviaImagenProducto" alt="Vista previa de la imagen principal">
                            </div>
                            <form id="formImagenProducto" enctype="multipart/form-data">
                                <div id="erroresImagenProducto" class="alert alert-danger d-none" role="alert"></div>
                                <label for="archivoImagenProducto" class="form-label">Seleccionar imagen</label>
                                <input type="file" class="form-control" id="archivoImagenProducto" name="imagen" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                                <small class="text-muted d-block mt-2">Formatos JPG, JPEG, PNG y WebP. Máximo 2 MB.</small>
                                <div class="d-grid mt-3">
                                    <button type="submit" class="cat-btn-guardar" id="btnGuardarImagenProducto"><i class="bi bi-upload me-1"></i>Guardar imagen</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Modelo 3D --}}
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-box me-2"></i>Modelo 3D</h6>
                            <div class="d-grid mb-3">
                                <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnRetirarModelo3DProducto"><i class="bi bi-trash me-1"></i>Retirar modelo 3D</button>
                            </div>
                            <div class="ratio ratio-4x3 border rounded-3 bg-light overflow-hidden mb-3">
                                <div class="d-flex flex-column justify-content-center align-items-center text-muted" id="sinModelo3DProducto">
                                    <i class="bi bi-box display-3 mb-2"></i>
                                    <span id="mensajeModelo3DProducto">Sin modelo 3D registrado</span>
                                </div>
                                <div class="d-none" id="visorModelo3DProducto"></div>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">Archivo actual:</small>
                                <div class="small text-break fw-semibold" id="nombreArchivoModelo3D">Ninguno</div>
                                <a class="small text-decoration-none d-none" id="enlaceModelo3DProducto" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-1"></i>Abrir archivo GLB</a>
                            </div>
                            @if(!config('sportcenter.permitir_carga_glb', false))<p class="alert alert-secondary small">La carga de modelos GLB está deshabilitada para la entrega. Los modelos existentes se mantienen.</p>@endif
                            <form id="formModelo3DProducto" enctype="multipart/form-data" @class(['d-none' => !config('sportcenter.permitir_carga_glb', false)])>
                                <div id="erroresModelo3DProducto" class="alert alert-danger d-none" role="alert"></div>
                                <label for="archivoModelo3DProducto" class="form-label">Seleccionar modelo 3D</label>
                                <input type="file" class="form-control" id="archivoModelo3DProducto" name="modelo_3d" accept=".glb,model/gltf-binary" required>
                                <small class="text-muted d-block mt-2">Formato GLB 2.0. Máximo 20 MB.</small>
                                <div class="d-grid mt-3">
                                    <button type="submit" class="cat-btn-guardar" id="btnGuardarModelo3DProducto"><i class="bi bi-upload me-1"></i>Guardar modelo</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Confirmación de retiro --}}
                <div class="alert alert-warning mt-3 mb-0 d-none" id="confirmacionRetirarModelo3D">
                    <h6 class="fw-bold">¿Retirar el modelo 3D?</h6>
                    <p class="small mb-3">El producto dejará de mostrar este modelo en el catálogo. La imagen principal y los demás datos se conservarán.</p>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="cat-btn-suave" id="btnCancelarRetirarModelo3D">Cancelar</button>
                        <button type="button" class="btn btn-danger btn-sm" id="btnConfirmarRetirarModelo3D">Retirar modelo</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal de proveedores asociados --}}
<div class="modal fade catalogo-modal" id="modalProveedoresProducto" tabindex="-1" aria-labelledby="tituloProveedoresProducto" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloProveedoresProducto"><i class="bi bi-truck me-2"></i>Proveedores del producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="proveedoresProductoId">
                <h5 class="fw-bold mb-3" id="nombreProductoProveedores">—</h5>
                <div id="avisoProveedoresProducto" class="d-none" role="alert"></div>

                {{-- Resumen comercial --}}
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Proveedores asociados</small>
                            <h4 class="mt-2 mb-0" id="totalProveedoresProducto">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Proveedores disponibles</small>
                            <h4 class="mt-2 mb-0 text-success" id="activosProveedoresProducto">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Menor costo de referencia</small>
                            <h4 class="mt-2 mb-0 text-success" id="menorCostoProducto">—</h4>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="bg-light border rounded-3 p-3 h-100">
                            <small class="text-muted">Mayor costo de referencia</small>
                            <h4 class="mt-2 mb-0" id="mayorCostoProducto">—</h4>
                        </div>
                    </div>
                </div>

                <div class="alert alert-light border">
                    <i class="bi bi-info-circle me-2"></i>Los costos mostrados son valores comerciales de referencia. El costo definitivo de adquisición se registrará al realizar una compra al proveedor.
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <h6 class="fw-bold mb-0">Proveedores asociados</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <input type="search" class="form-control form-control-sm w-auto" id="buscarProveedorProducto" placeholder="Buscar proveedor..." aria-label="Buscar proveedor">
                        <select class="form-select form-select-sm w-auto" id="ordenProveedoresProducto" aria-label="Ordenar proveedores">
                            <option value="nombre">Ordenar por nombre</option>
                            <option value="menor_costo">Menor costo primero</option>
                            <option value="mayor_costo">Mayor costo primero</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table cat-tabla align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Proveedor</th>
                                <th>Contacto</th>
                                <th>Código comercial</th>
                                <th>Costo de referencia</th>
                                <th>Estado comercial</th>
                            </tr>
                        </thead>
                        <tbody id="tablaProveedoresProducto">
                            <tr><td colspan="5" class="text-center py-3">Cargando proveedores...</td></tr>
                        </tbody>
                    </table>
                </div>
                <small class="text-muted d-block mt-3" id="contadorProveedoresProducto">0 proveedores</small>

                <div class="alert alert-light border mt-4 mb-0">
                    <i class="bi bi-gear me-2"></i>Las asociaciones comerciales y los costos de referencia pueden modificarse desde el módulo de proveedores.
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('admin.proveedores.index') }}" class="cat-btn-suave text-decoration-none"><i class="bi bi-truck me-1"></i>Gestionar proveedores</a>
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
