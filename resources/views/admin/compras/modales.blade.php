<!--modal de registro y edicion-->
<div class="modal fade catalogo-modal" id="modalCompra" tabindex="-1" aria-labelledby="tituloModalCompra" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form id="formCompra" class="modal-content d-flex flex-column" novalidate>
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="tituloModalCompra">Nueva compra</h5>
                    <small class="text-muted">Registro de adquisiciones de mercancía</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body overflow-auto">
                <div id="errorModalCompra" class="alert alert-danger d-none" role="alert" tabindex="-1"></div>
                <input type="hidden" id="compraId">

                <!--informacion general-->
                <h6 class="fw-bold mb-3"><i class="bi bi-clipboard-data me-2"></i>Información general</h6>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="compraProveedor" class="form-label fw-semibold">Proveedor *</label>
                        <select id="compraProveedor" class="form-select" required>
                            <option value="">Seleccionar proveedor</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="compraTienda" class="form-label fw-semibold">Sucursal receptora *</label>
                        <select id="compraTienda" class="form-select" required>
                            <option value="">Seleccionar sucursal</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="compraFactura" class="form-label fw-semibold">Número de factura del proveedor *</label>
                        <input type="text" id="compraFactura" class="form-control" maxlength="25" placeholder="Número de factura" required>
                        <small class="text-muted">Debe ser único para el proveedor seleccionado.</small>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="compraFecha" class="form-label fw-semibold">Fecha de compra *</label>
                        <input type="date" id="compraFecha" class="form-control" required>
                    </div>
                </div>

                <hr class="my-4">

                <!--mercancia seleccionada-->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold mb-1"><i class="bi bi-box-seam me-2"></i>Mercancía seleccionada</h6>
                        <small class="text-muted">Agrega las variantes y cantidades que deseas adquirir.</small>
                    </div>
                    <button type="button" id="btnAgregarMercancia" class="cat-btn-nuevo" disabled><i class="bi bi-plus-lg"></i>Agregar mercancía</button>
                </div>

                <div id="avisoMercanciaCompra" class="alert alert-light border small">
                    <i class="bi bi-info-circle me-1"></i>Selecciona un proveedor y una sucursal para agregar mercancía.
                </div>

                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Producto / Variante</th>
                                <th>Stock local</th>
                                <th>Cantidad</th>
                                <th>Costo unitario</th>
                                <th>Descuento</th>
                                <th>Impuesto</th>
                                <th class="text-end">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="detallesCompra">
                            <tr><td colspan="8" class="text-center py-4 text-muted">Todavía no has agregado mercancía.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between flex-wrap gap-2 mt-2">
                    <small class="text-muted" id="contadorVariantesCompra">0 variantes seleccionadas</small>
                    <small class="text-muted" id="contadorUnidadesCompra">0 unidades</small>
                </div>

                <hr class="my-4">

                <!--observaciones y resumen-->
                <div class="row g-4">
                    <div class="col-12 col-lg-6">
                        <label for="compraObservaciones" class="form-label fw-semibold">Observaciones</label>
                        <textarea id="compraObservaciones" class="form-control" rows="5" maxlength="2000" placeholder="Información adicional de la compra..."></textarea>
                        <div class="alert alert-info small mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i>Guardar esta compra no realizará ningún pago ni modificará las existencias.
                        </div>
                    </div>
                    <div class="col-12 col-lg-6">
                        <div class="bg-light border rounded-3 p-3">
                            <h6 class="fw-bold mb-3">Resumen de compra</h6>
                            @foreach([
                                ['id' => 'compraSubtotal', 'nombre' => 'Subtotal', 'clase' => ''],
                                ['id' => 'compraDescuento', 'nombre' => 'Descuentos', 'clase' => 'text-success'],
                                ['id' => 'compraBaseImponible', 'nombre' => 'Base imponible', 'clase' => ''],
                                ['id' => 'compraImpuesto', 'nombre' => 'Impuestos', 'clase' => '']
                            ] as $importe)
                                <div class="d-flex justify-content-between gap-3 mb-2">
                                    <span>{{ $importe['nombre'] }}</span>
                                    <span class="fw-semibold {{ $importe['clase'] }}" id="{{ $importe['id'] }}">L 0.00</span>
                                </div>
                            @endforeach
                            <hr>
                            <div class="d-flex justify-content-between align-items-center gap-3">
                                <strong>Total de compra</strong>
                                <h4 class="mb-0 fw-bold" id="compraTotal">L 0.00</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn-guardar" id="btnGuardarCompra" disabled><i class="bi bi-floppy me-1"></i>Guardar borrador</button>
            </div>
        </form>
    </div>
</div>

<!--modal de seleccion de mercancia-->
<div class="modal fade catalogo-modal" id="modalMercanciaCompra" tabindex="-1" aria-labelledby="tituloModalMercanciaCompra" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content d-flex flex-column">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="tituloModalMercanciaCompra">Seleccionar mercancía</h5>
                    <small class="text-muted" id="contextoMercanciaCompra">Productos disponibles del proveedor</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body overflow-auto">
                <div id="errorMercanciaCompra" class="alert alert-danger d-none" role="alert" tabindex="-1"></div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-lg-6">
                        <div class="cat-buscar w-100">
                            <i class="bi bi-search"></i>
                            <input type="search" id="buscarMercanciaCompra" placeholder="Buscar producto, marca, talla, color o SKU..." aria-label="Buscar mercancía">
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <select id="filtroMarcaMercancia" class="form-select" aria-label="Filtrar marca">
                            <option value="">Todas las marcas</option>
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <select id="filtroStockMercancia" class="form-select" aria-label="Filtrar existencias">
                            <option value="">Todas las existencias</option>
                            <option value="agotado">Agotadas</option>
                            <option value="bajo">Stock bajo</option>
                            <option value="disponible">Disponibles</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <span class="cat-contador" id="contadorMercanciaDisponible">0 variantes</span>
                    <small class="text-muted">Las existencias corresponden a la sucursal receptora.</small>
                </div>

                <div class="table-responsive border rounded-3">
                    <table class="table cat-tabla align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Variante / SKU</th>
                                <th class="text-center">Stock local</th>
                                <th class="text-center">Stock global</th>
                                <th class="text-end">Costo de referencia</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaMercanciaCompra">
                            <tr><td colspan="6" class="text-center py-4 text-muted">Selecciona un proveedor.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <span class="text-muted small" id="contadorMercanciaSeleccionada">0 variantes seleccionadas</span>
                <button type="button" class="cat-btn-guardar" data-bs-dismiss="modal"><i class="bi bi-check-lg me-1"></i>Volver a la compra</button>
            </div>
        </div>
    </div>
</div>

<!--modal de comparacion de costos-->
<div class="modal fade catalogo-modal" id="modalCompararCompra" tabindex="-1" aria-labelledby="tituloModalCompararCompra" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content d-flex flex-column">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="tituloModalCompararCompra">Comparar proveedores</h5>
                    <small class="text-muted" id="nombreProductoCompararCompra"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body overflow-auto">
                <div id="errorCompararCompra" class="alert alert-danger d-none" role="alert" tabindex="-1"></div>

                <div class="alert alert-light border small">
                    <i class="bi bi-info-circle me-1"></i>Los costos son referenciales y pueden variar según la factura del proveedor.
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Proveedor</th>
                                <th>Contacto</th>
                                <th class="text-end">Costo unitario</th>
                            </tr>
                        </thead>
                        <tbody id="tablaCompararCompra">
                            <tr><td colspan="3" class="text-center py-4 text-muted">Consultando proveedores...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Volver a mercancía</button>
            </div>
        </div>
    </div>
</div>

<!--modal de detalles de compra-->
<div class="modal fade catalogo-modal" id="modalDetalleCompra" tabindex="-1" aria-labelledby="tituloDetalleCompra" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content d-flex flex-column">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="tituloDetalleCompra">Detalles de compra</h5>
                    <small class="text-muted" id="subtituloDetalleCompra"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body overflow-auto">
                <div id="errorDetalleCompra" class="alert alert-danger d-none" role="alert" tabindex="-1"></div>
                <div id="contenidoDetalleCompra">
                    <div class="text-center py-5 text-muted">Consultando compra...</div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger d-none" id="btnAnularDesdeDetalle"><i class="bi bi-x-circle me-1"></i>Anular compra</button>
                <button type="button" class="btn btn-outline-success d-none" id="btnPagarDesdeDetalle"><i class="bi bi-credit-card me-1"></i>Pagar compra</button>
                <button type="button" class="cat-btn-suave d-none" id="btnEditarDesdeDetalle"><i class="bi bi-pencil me-1"></i>Editar</button>
                <button type="button" class="cat-btn-guardar" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!--modal de anulacion-->
<div class="modal fade catalogo-modal" id="modalAnularCompra" tabindex="-1" aria-labelledby="tituloAnularCompra" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content d-flex flex-column" id="formAnularCompra" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="tituloAnularCompra">Anular compra</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body overflow-auto">
                <div id="errorAnularCompra" class="alert alert-danger d-none" role="alert" tabindex="-1"></div>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-1"></i>La compra quedará anulada permanentemente, pero se conservará en el historial.
                </div>

                <div class="border rounded-3 p-3 mb-3" id="resumenAnularCompra"></div>

                <label for="motivoAnularCompra" class="form-label fw-semibold">Motivo de anulación *</label>
                <textarea class="form-control" id="motivoAnularCompra" rows="4" maxlength="1000" placeholder="Indica por qué se anula esta compra..." required></textarea>

                <small class="text-muted d-block mt-2">Esta operación no modificará las existencias ni realizará movimientos financieros.</small>
            </div>

            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger" id="btnConfirmarAnularCompra"><i class="bi bi-x-circle me-1"></i>Confirmar anulación</button>
            </div>
        </form>
    </div>
</div>

<!--modal de pago de compras-->
<div class="modal fade catalogo-modal" id="modalPagarCompra" tabindex="-1" aria-labelledby="tituloPagarCompra" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content d-flex flex-column" id="formPagarCompra" novalidate>
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="tituloPagarCompra">Pago a proveedor</h5>
                    <small class="text-muted">Procesamiento de pago de mercancía</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body overflow-auto">
                <div id="errorPagarCompra" class="alert alert-danger d-none" role="alert" tabindex="-1"></div>
                <div id="resumenPagarCompra" class="border rounded-3 p-3 mb-4"></div>

                <h6 class="fw-bold mb-3"><i class="bi bi-bank me-2"></i>Información bancaria</h6>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="pagoCompraCuenta" class="form-label fw-semibold">Cuenta bancaria *</label>
                        <select id="pagoCompraCuenta" class="form-select" required>
                            <option value="">Seleccionar cuenta bancaria</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="bg-light border rounded-3 p-3">
                            <div class="d-flex justify-content-between mb-2"><span>Saldo disponible</span><strong id="pagoCompraSaldo">L 0.00</strong></div>
                            <div class="d-flex justify-content-between mb-2"><span>Importe a pagar</span><strong class="text-danger" id="pagoCompraImporte">L 0.00</strong></div>
                            <hr>
                            <div class="d-flex justify-content-between"><span>Saldo posterior</span><strong id="pagoCompraSaldoPosterior">L 0.00</strong></div>
                        </div>
                        <div id="avisoFondosCompra" class="alert alert-warning mt-2 mb-0 d-none"><i class="bi bi-exclamation-triangle me-1"></i>Fondos insuficientes para realizar el pago.</div>
                    </div>
                    <div class="col-12">
                        <label for="pagoCompraMetodo" class="form-label fw-semibold">Método de pago *</label>
                        <select id="pagoCompraMetodo" class="form-select" required>
                            <option value="">Seleccionar método de pago</option>
                        </select>
                    </div>
                </div>

                <!--pago mediante transferencia-->
                <div id="seccionTransferenciaCompra" class="d-none mt-4">
                    <h6 class="fw-bold"><i class="bi bi-arrow-left-right me-2"></i>Transferencia bancaria</h6>
                    <label for="pagoCompraReferencia" class="form-label">Referencia bancaria *</label>
                    <div class="input-group">
                        <input type="text" id="pagoCompraReferencia" class="form-control" maxlength="100" placeholder="Ingrese la referencia bancaria">
                        <button type="button" class="btn btn-outline-secondary" id="btnGenerarReferenciaCompra"><i class="bi bi-arrow-repeat me-1"></i>Generar referencia</button>
                    </div>
                    <div id="avisoReferenciaCompra" class="small text-success mt-2 d-none"></div>
                </div>

                <!--pago mediante tarjeta-->
                <div id="seccionTarjetaCompra" class="d-none mt-4">
                    <h6 class="fw-bold"><i class="bi bi-credit-card me-2"></i>Tarjeta bancaria</h6>
                    <label for="pagoCompraTarjeta" class="form-label">Seleccionar tarjeta *</label>
                    <select id="pagoCompraTarjeta" class="form-select">
                        <option value="">Seleccionar tarjeta</option>
                        <option value="SIM-VISA">Visa empresarial</option>
                        <option value="SIM-MASTERCARD">Mastercard empresarial</option>
                        <option value="SIM-AMEX">American Express empresarial</option>
                    </select>
                </div>

                <div class="alert alert-light border mt-4 mb-3 small">
                    <i class="bi bi-info-circle me-1"></i>Después de confirmar el pago, la compra quedará pendiente de recepción. Las existencias se actualizarán cuando se reciba la mercancía.
                </div>

                <div class="form-check">
                    <input type="checkbox" id="confirmacionPagoCompra" class="form-check-input">
                    <label for="confirmacionPagoCompra" class="form-check-label">Confirmo que los datos bancarios y el importe de la compra son correctos.</label>
                </div>
                <small class="text-muted d-block mt-3">Entorno de demostración · No se realizan cargos bancarios reales.</small>
            </div>

            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" id="btnConfirmarPagoCompra" class="cat-btn-guardar" disabled><i class="bi bi-shield-check me-1"></i>Confirmar pago</button>
            </div>
        </form>
    </div>
</div>

<!--modal de recepcion de mercancia-->
<div class="modal fade catalogo-modal" id="modalRecibirCompra" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="formRecibirCompra">
            <div class="modal-header">
                <h5 class="modal-title">Recepción de mercancía</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="errorRecibirCompra" role="alert" tabindex="-1"></div>
                <div id="resumenRecibirCompra"></div>
                <div class="alert alert-info mt-3 small"><i class="bi bi-info-circle me-1"></i>Al confirmar, se actualizarán las existencias y el costo de adquisición. No se realizará ningún cargo adicional.</div>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="confirmacionRecibirCompra">
                    <label class="form-check-label" for="confirmacionRecibirCompra">Confirmo que he recibido toda la mercancía y verificado las cantidades indicadas.</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn-guardar" id="btnConfirmarRecibirCompra" disabled><i class="bi bi-box-seam me-1"></i>Confirmar recepción</button>
            </div>
        </form>
    </div>
</div>