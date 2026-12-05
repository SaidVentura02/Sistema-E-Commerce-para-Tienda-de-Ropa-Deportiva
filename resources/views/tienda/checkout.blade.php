<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Finalizar compra | Sport Center</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700&family=Barlow+Condensed:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link href="{{ asset('css/checkout-ad.css') }}" rel="stylesheet">
  <link href="{{ asset('css/checkout-validacion.css') }}" rel="stylesheet">
</head>
<body>
  <div class="sc-promo">Envíos a Honduras · Retiro en tienda · Facturación SAR</div>

  <header class="sc-header">
    <div class="container-xl d-flex justify-content-between align-items-center">
      <a class="sc-brand" href="{{ route('inicio') }}"><i class="bi bi-lightning-charge-fill me-1"></i> Sport Center</a>
      <a href="{{ route('carrito.index') }}" class="text-dark fw-bold small text-uppercase text-decoration-underline">
        <i class="bi bi-arrow-left me-1"></i> Volver al carrito
      </a>
    </div>
  </header>

  <main class="container-xl py-4 py-lg-5"
        id="checkoutConfig"
        data-api-reverse="{{ route('api.ubicacion.reverse') }}"
        data-api-direcciones="{{ route('api.ubicacion.direcciones.index') }}"
        data-url-procesar="{{ route('checkout.procesar') }}"
        data-url-transferencia="{{ route('checkout.verificar-transferencia') }}"
        data-empresas-envio='@json($empresasEnvio)'
        data-municipio-origen="{{ $tiendas->first()?->municipio_id }}"
        data-total-productos="{{ $total }}"
        data-isv-productos="{{ $isv }}"
        data-csrf="{{ csrf_token() }}"
        data-municipios='@json($municipiosPorDepto)'
        data-municipio-inicial="{{ $direccionPrincipal->municipio_nombre ?? '' }}"
        data-lat-inicial="{{ (float) ($direccionPrincipal->latitud ?? 14.0723) }}"
        data-lng-inicial="{{ (float) ($direccionPrincipal->longitud ?? -87.1921) }}"
        data-dir-inicial="{{ $direccionPrincipal->direccion_detalle ?? 'Tegucigalpa, Francisco Morazán, Honduras' }}"
        data-ciudad-inicial="{{ $direccionPrincipal->municipio_nombre ?? 'Distrito Central' }}"
        data-depto-inicial="{{ $direccionPrincipal->departamento_nombre ?? 'Francisco Morazán' }}">
    <div class="mb-3">
      <div class="text-uppercase small fw-bold" style="color: #767677; letter-spacing: 0.1em;">Proceso de compra</div>
      <h1 class="sc-title mb-1">FINALIZAR COMPRA</h1>
      <p class="text-muted mb-0">Completa tus datos para preparar tus pedidos por sucursal.</p>
    </div>

    <div class="sc-steps" aria-label="Pasos del checkout">
      <div class="sc-step-pill active" data-step-indicator="1">1. Entrega</div>
      <i class="bi bi-arrow-right"></i>
      <div class="sc-step-pill" data-step-indicator="2">2. Datos fiscales</div>
      <i class="bi bi-arrow-right"></i>
      <div class="sc-step-pill" data-step-indicator="3">3. Pago</div>
    </div>

    <div class="row g-4 align-items-start">
      <section class="col-lg-8" aria-label="Formulario de compra">
        <div class="sc-box">
          <div class="border-bottom pb-3 mb-4">
            <div class="small fw-bold text-uppercase" style="color: #767677; letter-spacing: 0.1em;">
              PASO <span id="current-step">01</span> DE 03
            </div>
            <h2 class="h4 fw-bold text-uppercase mb-1" id="step-title">¿Cómo quieres recibir tu compra?</h2>
            <p class="text-muted small mb-0" id="step-intro">Escoge una dirección guardada o marca tu punto exacto en el mapa.</p>
          </div>

          <form id="checkout-form" novalidate>
            {{-- PASO 1: ENTREGA --}}
            <section class="form-step" data-step="1" aria-label="Entrega">
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="sc-choice selected" for="delivery-home">
                    <input type="radio" name="tipo_entrega" id="delivery-home" value="envio" checked>
                    <div>
                      <strong class="text-uppercase d-block"><i class="bi bi-truck me-1"></i> Envío a domicilio</strong>
                      <small class="text-muted">Marca tu ubicación exacta en el mapa.</small>
                    </div>
                    <i class="bi bi-check-lg fs-5"></i>
                  </label>
                </div>
                <div class="col-md-6">
                  <label class="sc-choice" for="delivery-store">
                    <input type="radio" name="tipo_entrega" id="delivery-store" value="retiro_tienda">
                    <div>
                      <strong class="text-uppercase d-block"><i class="bi bi-shop me-1"></i> Retiro en tienda</strong>
                      <small class="text-muted">Recoge en la sucursal de tu preferencia.</small>
                    </div>
                    <i class="bi bi-check-lg fs-5"></i>
                  </label>
                </div>
              </div>

              <div id="address-fields">
                <div class="alert rounded-0 border-0 mb-4" style="background: #eceff1; color: #000; font-size: 13px;">
                  <i class="bi bi-info-circle-fill me-1"></i>
                  <strong>Cobertura de envío a domicilio:</strong> Actualmente solo realizamos entregas en los departamentos de
                  <strong>Francisco Morazán, Cortés, Atlántida y Comayagua</strong>. Si te encuentras en otro departamento, selecciona <em>Retiro en tienda</em>.
                </div>

                <div id="saved-addresses-wrapper" class="d-none mb-4">
                  <div class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.08em;">Mis ubicaciones guardadas</div>
                  <div id="saved-addresses-list" class="d-grid gap-2"></div>
                </div>

                <div class="row g-3">
                  <div class="col-md-6">
                    <label for="full-name" class="form-label">Nombre de quien recibe *</label>
                    <input id="full-name" type="text" class="form-control" placeholder="Nombre completo" maxlength="150"
                           value="{{ $usuario->name ?? '' }}">
                  </div>
                  <div class="col-md-6">
                    <label for="phone" class="form-label">Teléfono *</label>
                    <input id="phone" type="tel" class="form-control" placeholder="Ej. 9999-9999" maxlength="20"
                           value="{{ $direccionPrincipal->telefono ?? $usuario->cliente?->telefono ?? $usuario->telefono ?? '' }}">
                  </div>

                  <div class="col-md-6">
                    <label for="department" class="form-label">Departamento *</label>
                    @php $deptoActual = $direccionPrincipal->departamento_nombre ?? ''; @endphp
                    <select id="department" class="form-select">
                      <option value="">Seleccionar departamento habilitado</option>
                      @foreach ($departamentos as $depto)
                        <option value="{{ $depto->nombre }}"
                                data-id="{{ $depto->id }}"
                                {{ str_contains($deptoActual, $depto->nombre) ? 'selected' : '' }}>
                          {{ $depto->nombre }}
                        </option>
                      @endforeach
                    </select>
                    <small class="text-muted d-block mt-1" style="font-size: 12px;">
                      Solo realizamos entregas en estos departamentos.
                    </small>
                  </div>
                  <div class="col-md-6">
                    <label for="city" class="form-label">Ciudad / municipio *</label>
                    <select id="city" class="form-select">
                      <option value="">Selecciona primero un departamento</option>
                    </select>
                    <small class="text-muted d-block mt-1" style="font-size: 12px;">
                      Al elegir departamento y municipio, el mapa se centrará en esa zona.
                    </small>
                  </div>

                  <div class="col-12">
                    <label class="form-label">Ubicación exacta de entrega *</label>
                    <div id="location-preview" class="location-preview-box {{ $direccionPrincipal ? 'selected' : '' }} d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                      <div>
                        <div class="fw-bold text-dark" id="location-title">
                          @if($direccionPrincipal)
                            <i class="bi bi-check-circle-fill me-1"></i> {{ $direccionPrincipal->direccion_detalle }}
                          @else
                            <i class="bi bi-pin-map me-1"></i> Aún no has marcado tu ubicación en el mapa
                          @endif
                        </div>
                        <small class="text-muted d-block mt-1" id="location-coords">
                          @if($direccionPrincipal && $direccionPrincipal->latitud)
                            Coordenadas: {{ $direccionPrincipal->latitud }}, {{ $direccionPrincipal->longitud }}
                          @else
                            Haz clic en el botón para abrir el mapa y fijar el punto de entrega.
                          @endif
                        </small>
                      </div>
                      <button type="button" class="sc-btn-black flex-shrink-0" style="height: 40px;" data-bs-toggle="modal" data-bs-target="#modalMapaEntrega">
                        <i class="bi bi-geo-alt-fill"></i> Abrir mapa
                      </button>
                    </div>

                    <input type="hidden" id="direccion_id" value="{{ $direccionPrincipal->id ?? '' }}">
                    <input type="hidden" id="latitud" value="{{ $direccionPrincipal->latitud ?? '' }}">
                    <input type="hidden" id="longitud" value="{{ $direccionPrincipal->longitud ?? '' }}">
                    <input type="hidden" id="street" value="{{ $direccionPrincipal->direccion_detalle ?? '' }}">
                  </div>

                  <div class="col-12">
                    <label for="referencia" class="form-label">Referencia adicional (opcional)</label>
                    <input id="referencia" type="text" class="form-control" placeholder="Ej. Portón negro, frente a parque, casa #12" maxlength="200"
                           value="{{ $direccionPrincipal->referencia ?? '' }}">
                  </div>
                  <div class="col-12">
                    <div class="form-check">
                      <input class="form-check-input rounded-0" type="checkbox" id="es-principal-check" {{ !$direccionPrincipal ? 'checked' : '' }}>
                      <label class="form-check-label small" for="es-principal-check">Marcar como mi dirección principal de entrega</label>
                    </div>
                  </div>
                </div>
              </div>

              <div id="selector-empresa-envio" class="border p-3 mb-4 d-none">
                  <h6 class="fw-bold text-uppercase mb-3"><i class="bi bi-truck me-2"></i>Empresa de entrega</h6>
                  <div class="alert alert-light border small mb-3" id="tipo-envio-texto"></div>
                  <label for="empresa-envio" class="form-label">Seleccionar transportista *</label>
                  <select id="empresa-envio" class="form-select">
                      <option value="">Seleccionar empresa</option>
                  </select>
                  <div class="d-flex justify-content-between mt-3 pt-3 border-top">
                      <span>Cargo de entrega</span>
                      <strong id="importe-envio">L 0.00</strong>
                  </div>
                  <small class="text-muted d-block mt-2">El número de guía estará disponible al confirmar tu pedido.</small>
              </div>


              {{-- SELECTOR INTERACTIVO DE SUCURSALES PARA RETIRO EN TIENDA --}}
              <div id="pickup-message" class="d-none">
                <div class="alert rounded-0 border-0 mb-3" style="background: #eceff1; color: #000; font-size: 13px;">
                  <i class="bi bi-info-circle-fill me-1"></i>
                  <strong>Retiro en tienda:</strong> Tu pedido estará disponible en la sucursal seleccionada. Presenta tu número de pedido y documento de identidad al retirarlo.
                </div>

                <div class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.08em;">
                  Sucursal de retiro
                </div>

                @php
                  $tiendaDefaultId = !empty($tiendasIdsCarrito)
                      ? (int) $tiendasIdsCarrito[0]
                      : (int) ($tiendas->first()->id ?? 0);
                @endphp

                <div class="row g-3" id="store-cards-list">
                  @forelse ($tiendas as $tienda)
                    @php
                      $esRecomendada = in_array((int) $tienda->id, $tiendasIdsCarrito ?? [], true);
                      $estaSeleccionada = (int) $tienda->id === $tiendaDefaultId;
                    @endphp
                    <div class="col-md-6">
                      <label for="store-radio-{{ $tienda->id }}"
                             class="store-pickup-card d-block border p-3 h-100 {{ $estaSeleccionada ? 'border-dark border-2' : '' }}"
                             style="cursor: pointer; background: {{ $estaSeleccionada ? '#fafafa' : '#fff' }}; transition: all 0.15s ease;">
                        <input type="radio"
                               name="tienda_retiro_id"
                               id="store-radio-{{ $tienda->id }}"
                               value="{{ $tienda->id }}"
                               data-nombre="{{ $tienda->nombre }}"
                               class="d-none"
                               {{ $estaSeleccionada ? 'checked' : '' }}>

                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <strong class="text-uppercase d-block" style="font-size: 14px;">
                            <i class="bi bi-shop me-1"></i> {{ $tienda->nombre }}
                          </strong>
                          <span class="store-selected-badge badge bg-dark rounded-0 {{ $estaSeleccionada ? '' : 'd-none' }}"
                                style="font-size: 10px; letter-spacing: 0.06em;">
                            <i class="bi bi-check-lg me-1"></i>SELECCIONADA
                          </span>
                        </div>

                        @if ($esRecomendada)
                          <div class="mb-2">
                            <span class="badge rounded-0 border border-dark text-dark" style="background: #eceff1; font-size: 10px;">
                              SUCURSAL DE ORIGEN DEL INVENTARIO
                            </span>
                          </div>
                        @endif

                        @if (!empty($tienda->municipio_nombre) || !empty($tienda->departamento_nombre))
                          <div class="small text-muted mb-1">
                            <i class="bi bi-geo-alt me-1"></i>
                            {{ collect([$tienda->municipio_nombre ?? null, $tienda->departamento_nombre ?? null])->filter()->implode(', ') }}
                          </div>
                        @endif

                        @if (!empty($tienda->direccion))
                          <div class="small text-dark mb-1">
                            <strong>Dirección:</strong> {{ $tienda->direccion }}
                          </div>
                        @endif

                        @if (!empty($tienda->telefono))
                          <div class="small text-muted mb-1">
                            <i class="bi bi-telephone me-1"></i> {{ $tienda->telefono }}
                          </div>
                        @endif

                        @if (!empty($tienda->correo))
                          <div class="small text-muted">
                            <i class="bi bi-envelope me-1"></i> {{ $tienda->correo }}
                          </div>
                        @endif
                      </label>
                    </div>
                  @empty
                    <div class="col-12">
                      <div class="alert alert-secondary rounded-0 mb-0 small">
                        No hay sucursales registradas en el sistema en este momento.
                      </div>
                    </div>
                  @endforelse
                </div>
              </div>
            </section>

            {{-- PASO 2: DATOS FISCALES --}}
            <section class="form-step d-none" data-step="2" aria-label="Datos fiscales">
              <div class="alert rounded-0 mb-3" style="background: #eceff1; color: #000; font-size: 14px;">
                <i class="bi bi-receipt me-1"></i> Estos datos se emitirán en tu Factura SAR con CAI activo e ISV del 15%.
              </div>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label" for="fiscal-name">Nombre para facturar *</label>
                  <input class="form-control" id="fiscal-name" placeholder="Nombre o razón social" maxlength="150"
                         value="{{ $usuario->name ?? '' }}">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="fiscal-rtn">RTN (opcional, deja vacío para CF)</label>
                  <input class="form-control" id="fiscal-rtn" placeholder="Ej. 08011999123456" inputmode="numeric" maxlength="14"
                         value="{{ $usuario->cliente?->rtn ?? $usuario->rtn ?? '' }}">
                </div>
                <div class="col-12">
                  <label class="form-label" for="fiscal-email">Correo para confirmación *</label>
                  <input class="form-control" id="fiscal-email" type="email" placeholder="correo@ejemplo.com" maxlength="150"
                         value="{{ $usuario->email ?? '' }}">
                </div>
              </div>
            </section>

            {{-- PASO 3: PAGO (TARJETA Y TRANSFERENCIA) --}}
            <section class="form-step d-none" data-step="3" aria-label="Pago">
              <div class="small fw-bold text-uppercase mb-3" style="letter-spacing: 0.08em;">Selecciona un método de pago</div>
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="sc-choice selected" for="pay-card">
                    <input type="radio" name="metodo_pago" id="pay-card" value="tarjeta" checked>
                    <div>
                      <strong class="text-uppercase d-block"><i class="bi bi-credit-card-2-front me-2"></i>Tarjeta</strong>
                      <small class="text-muted">Crédito o débito (Visa / Mastercard)</small>
                    </div>
                    <i class="bi bi-check-lg fs-5"></i>
                  </label>
                </div>
                <div class="col-md-6">
                  <label class="sc-choice" for="pay-transfer">
                    <input type="radio" name="metodo_pago" id="pay-transfer" value="transferencia">
                    <div>
                      <strong class="text-uppercase d-block"><i class="bi bi-bank me-2"></i>Transferencia bancaria</strong>
                      <small class="text-muted">Depósito o transferencia electrónica</small>
                    </div>
                    <i class="bi bi-check-lg fs-5"></i>
                  </label>
                </div>
              </div>

              {{-- FORMULARIO DE TARJETA --}}
              <div id="form-tarjeta" class="border p-3 p-md-4" style="background: #fafafa;">
                  <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                      <span class="small fw-bold text-uppercase"><i class="bi bi-shield-lock-fill me-1"></i> Tarjeta bancaria</span>
                      <span class="small text-muted fw-bold">VISA · MC · AMEX</span>
                  </div>
                  <div class="row g-3">
                      <div class="col-12">
                          <label for="card-holder" class="form-label">Titular de la tarjeta</label>
                          <input type="text" class="form-control text-uppercase" id="card-holder" value="{{ $usuario->name }}" autocomplete="cc-name" maxlength="100">
                      </div>
                      <div class="col-12">
                          <label for="card-number" class="form-label">Número de tarjeta *</label>
                          <div class="input-group" id="card-number-group">
                              <input type="text" class="form-control" id="card-number" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="0000 0000 0000 0000">
                              <span class="input-group-text bg-white" id="card-brand"><i class="bi bi-credit-card"></i></span>
                          </div>
                          <small id="card-status" class="d-block mt-1 text-muted"></small>
                      </div>
                      <div class="col-7">
                          <label for="card-expiry" class="form-label">Vencimiento *</label>
                          <input type="text" class="form-control" id="card-expiry" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/AA" maxlength="5">
                      </div>
                      <div class="col-5">
                          <label for="card-cvv" class="form-label">CVV *</label>
                          <input type="password" class="form-control" id="card-cvv" inputmode="numeric" autocomplete="off" placeholder="•••" maxlength="4">
                      </div>
                      <div class="col-12">
                          <div class="border bg-white p-3 d-flex justify-content-between align-items-center">
                              <span>Total a pagar</span>
                              <strong class="fs-5"><span data-total-con-envio>L {{ number_format($total, 2) }}</span></strong>
                          </div>
                      </div>
                  </div>
                  <small class="text-muted d-block mt-3">Entorno de demostración. Utiliza exclusivamente datos de prueba.</small>
              </div>

              <div id="form-transferencia" class="border p-3 p-md-4 d-none" style="background: #fafafa;">
                  <div class="border-bottom pb-2 mb-3">
                      <span class="small fw-bold text-uppercase"><i class="bi bi-bank2 me-1"></i> Transferencia bancaria</span>
                  </div>
                  <div class="border bg-white p-3 mb-3">
                      <strong>Sport Center Honduras</strong>
                      <div class="small text-muted">Banco Comercial · Cuenta empresarial</div>
                      <hr>
                      <div class="d-flex justify-content-between">
                          <span>Importe requerido</span>
                          <strong><span data-total-con-envio>L {{ number_format($total, 2) }}</span></strong>
                      </div>
                  </div>
                  <label class="form-label" for="transfer-reference">Referencia bancaria *</label>
                  <input type="text" class="form-control text-uppercase" id="transfer-reference" placeholder="Número de referencia bancaria" maxlength="50" autocomplete="off">
                  <div id="transfer-message" class="small mt-2 d-none" role="status"></div>
                  <small class="text-muted d-block mt-3">Ingresa una referencia bancaria de prueba previamente registrada.</small>
              </div>
            </section>

            <div id="form-alert" class="alert alert-danger rounded-0 mt-3 d-none" style="border-left: 4px solid #e32b2b; background: #fff8f8; color: #b71c1c;" role="alert"></div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
              <button id="prev-btn" type="button" class="sc-btn-white d-none"><i class="bi bi-arrow-left"></i> Anterior</button>
              <button id="next-btn" type="button" class="sc-btn-black ms-auto">Continuar <i class="bi bi-arrow-right"></i></button>
            </div>
          </form>
        </div>
      </section>

      <aside class="col-lg-4" aria-label="Resumen de compra">
        <div class="sc-box">
          <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <h2 class="h5 fw-bold text-uppercase mb-0">TU PEDIDO</h2>
            <span class="small fw-bold">{{ $unidades }} ART.</span>
          </div>

          @foreach ($gruposPorTienda as $tiendaId => $itemsTienda)
            <div class="mb-3 pb-3 border-bottom">
              <div class="d-flex justify-content-between small fw-bold text-uppercase mb-2" style="background: #eceff1; padding: 6px 10px;">
                <span><i class="bi bi-geo-alt-fill me-1"></i>{{ $itemsTienda->first()['tienda_nombre'] }}</span>
                <span>{{ $itemsTienda->sum('cantidad') }} art.</span>
              </div>
              @foreach ($itemsTienda as $item)
                @php
                  $tieneOferta = !empty($item['precio_original']) && $item['precio_original'] > $item['precio'];
                @endphp
                <div class="d-flex justify-content-between align-items-start small mb-2">
                  <div>
                    <strong class="d-block">
                      {{ $item['nombre'] }}
                      @if ($tieneOferta)
                        <span class="badge rounded-0 ms-1" style="background-color: #e32b2b; font-size: 9px; letter-spacing: 0.05em;">OFERTA</span>
                      @endif
                    </strong>
                    <span class="text-muted">{{ $item['talla'] }} · {{ $item['color'] }} · {{ $item['cantidad'] }} unid.</span>
                  </div>
                  <div class="text-end flex-shrink-0 ms-2">
                    @if ($tieneOferta)
                      <span class="fw-bold d-block" style="color: #e32b2b;">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</span>
                      <small class="text-decoration-line-through text-muted d-block">L {{ number_format($item['precio_original'] * $item['cantidad'], 2) }}</small>
                    @else
                      <span class="fw-bold">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</span>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @endforeach

          @if(($ahorroOfertas ?? 0) > 0)
            <div class="d-flex justify-content-between small mb-1 text-muted">
              <span>Precio regular</span>
              <span class="text-decoration-line-through">L {{ number_format($subtotalOriginal, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-2" style="color: #e32b2b;">
              <span><i class="bi bi-lightning-fill me-1"></i> Ahorro en ofertas</span>
              <strong>- L {{ number_format($ahorroOfertas, 2) }}</strong>
            </div>
          @endif

          <div class="d-flex justify-content-between small mb-2">
            <span>Subtotal productos</span>
            <strong>L {{ number_format($subtotal, 2) }}</strong>
          </div>
          @if(($descuento ?? 0) > 0)
            <div class="d-flex justify-content-between small mb-2" style="color: #e32b2b;">
              <span><i class="bi bi-tag-fill me-1"></i> {{ $motivoDescuento }}</span>
              <strong>- L {{ number_format($descuento, 2) }}</strong>
            </div>
          @endif
          <div class="d-flex justify-content-between small mb-2">
              <span>ISV de productos (15%)</span>
              <strong id="isv-con-envio">L {{ number_format($isv, 2) }}</strong>
          </div>
          <div class="d-flex justify-content-between small mb-3">
              <div>
                  <span>Cargo de entrega</span>
                  <small class="d-block text-muted" id="resumen-modalidad-envio">Selecciona modalidad de entrega</small>
              </div>
              <strong id="resumen-costo-envio">L 0.00</strong>
          </div>
          <hr>
          <div class="d-flex justify-content-between align-items-baseline">
            <span class="fw-bold text-uppercase">Total a pagar</span>
            <strong class="fs-4"><span data-total-con-envio>L {{ number_format($total, 2) }}</span></strong>
          </div>
        </div>
      </aside>
    </div>
  </main>

  <div class="modal fade" id="modalMapaEntrega" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-uppercase"><i class="bi bi-geo-alt-fill me-1"></i> Selecciona tu punto exacto de entrega</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <small class="text-muted">Haz clic en el mapa o arrastra el marcador azul hasta tu ubicación exacta.</small>
            <button type="button" class="btn btn-sm btn-outline-dark rounded-0" id="btn-gps"><i class="bi bi-crosshair"></i> Usar mi ubicación GPS</button>
          </div>
          <div id="mapa-entrega"></div>
          <div class="mt-3 p-2 border" style="background: #eceff1;">
            <small class="text-muted d-block">Dirección detectada:</small>
            <strong id="modal-direccion-texto" class="small">Mueve el marcador para detectar la dirección...</strong>
            <div class="text-muted small mt-1" id="modal-coords-texto">
              Lat: {{ number_format((float) ($direccionPrincipal->latitud ?? 14.0723), 6) }},
              Lng: {{ number_format((float) ($direccionPrincipal->longitud ?? -87.1921), 6) }}
            </div>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="sc-btn-white" style="height: 40px;" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="sc-btn-black" style="height: 40px;" id="btn-confirmar-ubicacion" data-bs-dismiss="modal"><i class="bi bi-check2-circle"></i> Confirmar ubicación</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script src="{{ asset('js/checkout-page.js') }}"></script>
</body>
</html>