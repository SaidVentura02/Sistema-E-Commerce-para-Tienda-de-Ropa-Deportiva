{{-- Modal de distribucion --}}
<div class="modal fade catalogo-modal" id="modalDetalleInventario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-boxes me-2"></i>Distribución de existencias</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="detalleProductoInventario" class="border rounded p-3 mb-3"></div>
                <div class="table-responsive">
                    <table class="table cat-tabla align-middle">
                        <thead>
                            <tr>
                                <th>Sucursal</th>
                                <th>Existencias</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody id="detalleTiendasInventario"></tbody>
                    </table>
                </div>
                <div class="alert alert-light border mb-0 d-flex justify-content-between">
                    <strong>Existencias generales</strong>
                    <strong id="detalleTotalInventario">0</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modales de operaciones --}}
@php
    $operacionesInventario = [
        'ajuste' => ['titulo' => 'Ajustar existencias', 'icono' => 'bi-sliders', 'boton' => 'Confirmar ajuste'],
        'salida' => ['titulo' => 'Registrar salida de mercancía', 'icono' => 'bi-box-arrow-right', 'boton' => 'Confirmar salida'],
        'traslado' => ['titulo' => 'Trasladar mercancía', 'icono' => 'bi-arrow-left-right', 'boton' => 'Confirmar traslado'],
    ];
@endphp

@foreach ($operacionesInventario as $operacion => $configuracion)
    <div class="modal fade catalogo-modal" id="modalInventario-{{ $operacion }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content d-flex flex-column" id="formInventario-{{ $operacion }}" data-operacion="{{ $operacion }}">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi {{ $configuracion['icono'] }} me-2"></i>{{ $configuracion['titulo'] }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body overflow-auto">
                    <input type="hidden" name="variante_id">
                    <div class="alert d-none" data-aviso role="alert" aria-live="polite" tabindex="-1"></div>
                    <div class="border rounded p-3 mb-3" data-producto></div>

                    <div class="row g-3">
                        <div class="{{ $operacion === 'traslado' ? 'col-12 col-md-6' : 'col-12' }}">
                            <label class="form-label fw-semibold" for="tienda-{{ $operacion }}">{{ $operacion === 'traslado' ? 'Sucursal de origen' : 'Sucursal' }}</label>
                            <select class="form-select" id="tienda-{{ $operacion }}" name="{{ $operacion === 'traslado' ? 'tienda_origen_id' : 'tienda_id' }}" data-origen required></select>
                        </div>

                        @if ($operacion === 'traslado')
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="destino-traslado">Sucursal de destino</label>
                                <select class="form-select" id="destino-traslado" name="tienda_destino_id" data-destino required></select>
                            </div>
                        @endif

                        @if ($operacion === 'salida')
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="motivoSalidaInventario">Tipo de salida</label>
                                <select class="form-select" id="motivoSalidaInventario" name="motivo_salida" required>
                                    <option value="DANOS">Daños</option>
                                    <option value="PERDIDA">Pérdida de mercancía</option>
                                    <option value="DEVOLUCION_PROVEEDOR">Devolución al proveedor</option>
                                    <option value="DONACION">Donación</option>
                                    <option value="USO_INTERNO">Uso interno</option>
                                    <option value="OTROS">Otros</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" for="destinoSalidaInventario">Destino de la mercancía</label>
                                <select class="form-select" id="destinoSalidaInventario" name="destino" required></select>
                            </div>
                            <div class="col-12 d-none" id="grupoDestinatarioInventario">
                                <label class="form-label fw-semibold" for="destinatarioSalidaInventario">Destinatario</label>
                                <input type="text" class="form-control" id="destinatarioSalidaInventario" name="destinatario" maxlength="150" placeholder="Identificar persona, empresa o departamento">
                            </div>
                        @endif

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Existencias actuales</label>
                            <div class="form-control bg-light" data-stock-actual>0</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold" for="cantidad-{{ $operacion }}">{{ $operacion === 'ajuste' ? 'Nueva existencia' : 'Cantidad de unidades' }}</label>
                            <input type="number" class="form-control" id="cantidad-{{ $operacion }}" name="{{ $operacion === 'ajuste' ? 'stock' : 'cantidad' }}" min="{{ $operacion === 'ajuste' ? 0 : 1 }}" max="999999" step="1" data-cantidad required>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="motivo-{{ $operacion }}">Motivo de la operación</label>
                            <textarea class="form-control" id="motivo-{{ $operacion }}" name="motivo" rows="3" maxlength="150" placeholder="Describe el motivo de esta operación..." required></textarea>
                            <div class="form-text text-end"><span data-contador-motivo>0</span>/150 caracteres</div>
                        </div>

                        <div class="col-12">
                            <div class="border rounded bg-light p-3">
                                <h6 class="fw-semibold"><i class="bi bi-calculator me-2"></i>Resultado estimado</h6>
                                <div data-resumen class="small text-muted">Completa los campos para visualizar el resultado.</div>
                            </div>
                        </div>

                        <div class="col-12 d-none" data-confirmacion>
                            <div class="alert alert-warning mb-0">
                                <h6 class="fw-bold"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar operación</h6>
                                <p class="small mb-2">Esta operación modificará las existencias y quedará registrada en el historial de inventario.</p>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="confirmar-{{ $operacion }}" data-confirmar>
                                    <label class="form-check-label" for="confirmar-{{ $operacion }}">He revisado las cantidades y confirmo la operación.</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="cat-btn-guardar" data-guardar data-texto="{{ $configuracion['boton'] }}"><i class="bi bi-check-lg me-1"></i>Revisar operación</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- Detalle de movimiento --}}
<div class="modal fade catalogo-modal" id="modalMovimientoInventario" tabindex="-1" aria-hidden="true" aria-labelledby="tituloMovimientoInventario">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloMovimientoInventario"><i class="bi bi-clock-history me-2"></i>Detalle del movimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body overflow-auto" id="contenidoMovimientoInventario">
                <p class="text-muted">Cargando información...</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="cat-btn-suave" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>