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
  <style>
    .form-control.is-invalid,
    .form-select.is-invalid {
      border-color: #e32b2b !important;
      background-color: #fff8f8;
      box-shadow: 0 0 0 0.15rem rgba(227, 43, 43, 0.18) !important;
    }
    .location-preview-box.is-invalid-box,
    .store-list-invalid {
      border: 1.5px solid #e32b2b !important;
      background-color: #fff8f8 !important;
      padding: 12px;
    }
    .sc-field-error {
      color: #e32b2b;
      font-size: 12px;
      font-weight: 600;
      margin-top: 4px;
      display: block;
    }
  </style>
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

  <main class="container-xl py-4 py-lg-5">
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

              {{-- SELECTOR INTERACTIVO DE SUCURSALES PARA RETIRO EN TIENDA --}}
              <div id="pickup-message" class="d-none">
                <div class="alert rounded-0 border-0 mb-3" style="background: #eceff1; color: #000; font-size: 13px;">
                  <i class="bi bi-info-circle-fill me-1"></i>
                  <strong>Retiro en tienda:</strong> Haz clic en la sucursal donde deseas recoger tu pedido. Presenta tu número de pedido y documento de identidad al retirarlo.
                </div>

                <div class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.08em;">
                  Selecciona la sucursal de retiro *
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
                  <span class="small fw-bold text-uppercase" style="letter-spacing: 0.08em;">
                    <i class="bi bi-shield-lock-fill me-1"></i> Datos de la tarjeta
                  </span>
                  <span class="small text-muted fw-bold">VISA · MASTERCARD</span>
                </div>

                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label" for="card-holder">Nombre del titular en la tarjeta *</label>
                    <input type="text" class="form-control text-uppercase" id="card-holder"
                           placeholder="COMO APARECE EN LA TARJETA" maxlength="100"
                           value="{{ strtoupper($usuario->name ?? '') }}">
                  </div>
                  <div class="col-12">
                    <label class="form-label" for="card-number">Número de tarjeta *</label>
                    <div class="input-group" id="card-number-group">
                      <span class="input-group-text rounded-0 bg-white"><i class="bi bi-credit-card"></i></span>
                      <input type="text" class="form-control" id="card-number"
                             placeholder="0000 0000 0000 0000" inputmode="numeric" maxlength="19" autocomplete="cc-number">
                    </div>
                  </div>
                  <div class="col-6">
                    <label class="form-label" for="card-expiry">Fecha de expiración (MM/AA) *</label>
                    <input type="text" class="form-control" id="card-expiry"
                           placeholder="MM/AA" inputmode="numeric" maxlength="5" autocomplete="cc-exp">
                  </div>
                  <div class="col-6">
                    <label class="form-label" for="card-cvv">Código de seguridad (CVV) *</label>
                    <input type="password" class="form-control" id="card-cvv"
                           placeholder="123" inputmode="numeric" maxlength="4" autocomplete="cc-csc">
                  </div>
                </div>
              </div>

              {{-- FORMULARIO DE TRANSFERENCIA BANCARIA --}}
              <div id="form-transferencia" class="border p-3 p-md-4 d-none" style="background: #fafafa;">
                <div class="border-bottom pb-2 mb-3">
                  <span class="small fw-bold text-uppercase" style="letter-spacing: 0.08em;">
                    <i class="bi bi-bank2 me-1"></i> Datos de la transferencia bancaria
                  </span>
                </div>

                <div class="alert rounded-0 border mb-3" style="background: #eceff1; color: #000; font-size: 13px;">
                  <strong class="text-uppercase d-block mb-1">Cuentas oficiales Sport Center Honduras S.A.:</strong>
                  <div>• <strong>BAC Credomatic (Lempiras):</strong> 741-892341-0</div>
                  <div>• <strong>Banco Atlántida (Lempiras):</strong> 1100-452189-3</div>
                  <div class="mt-1 text-muted">Transfiere el monto exacto de <strong>L {{ number_format($total, 2) }}</strong> e ingresa los datos de tu comprobante abajo.</div>
                </div>

                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label" for="transfer-bank">Banco emisor (desde donde transfieres) *</label>
                    <select class="form-select" id="transfer-bank">
                      <option value="">Selecciona tu banco</option>
                      <option value="BAC Credomatic">BAC Credomatic</option>
                      <option value="Banco Atlántida">Banco Atlántida</option>
                      <option value="Banco Ficohsa">Banco Ficohsa</option>
                      <option value="Banpaís">Banpaís</option>
                      <option value="Banco de Occidente">Banco de Occidente</option>
                      <option value="Davivienda">Davivienda</option>
                      <option value="Otro banco">Otro banco</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="transfer-reference">Número de referencia / comprobante *</label>
                    <input type="text" class="form-control" id="transfer-reference"
                           placeholder="Ej. TRF-98451203" maxlength="50">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="transfer-holder">Titular de la cuenta origen *</label>
                    <input type="text" class="form-control" id="transfer-holder"
                           placeholder="Nombre del titular que transfiere" maxlength="120"
                           value="{{ $usuario->name ?? '' }}">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="transfer-date">Fecha de la transferencia *</label>
                    <input type="date" class="form-control" id="transfer-date"
                           value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}">
                  </div>
                </div>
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
          <div class="d-flex justify-content-between small mb-3">
            <span>ISV (15%)</span>
            <strong>L {{ number_format($isv, 2) }}</strong>
          </div>
          <hr>
          <div class="d-flex justify-content-between align-items-baseline">
            <span class="fw-bold text-uppercase">Total a pagar</span>
            <strong class="fs-4">L {{ number_format($total, 2) }}</strong>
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
  <script>
  document.addEventListener('DOMContentLoaded', () => {
      const API_REVERSE = "{{ route('api.ubicacion.reverse') }}";
      const API_DIRECCIONES = "{{ route('api.ubicacion.direcciones.index') }}";
      const MUNICIPIOS_POR_DEPTO = @json($municipiosPorDepto);
      const MUNICIPIO_INICIAL = @json($direccionPrincipal->municipio_nombre ?? '');

      let pasoActual = 1, mapa = null, marcador = null;
      let latSel = {{ (float) ($direccionPrincipal->latitud ?? 14.0723) }};
      let lngSel = {{ (float) ($direccionPrincipal->longitud ?? -87.1921) }};
      let dirDet = @json($direccionPrincipal->direccion_detalle ?? 'Tegucigalpa, Francisco Morazán, Honduras');
      let ciudadDet = @json($direccionPrincipal->municipio_nombre ?? 'Distrito Central');
      let deptoDet = @json($direccionPrincipal->departamento_nombre ?? 'Francisco Morazán');

      const $ = id => document.getElementById(id);
      const alertBox = $('form-alert');

      function mostrarAlerta(msg) {
          alertBox.innerHTML = `<i class="bi bi-exclamation-circle-fill me-1"></i> ${msg}`;
          alertBox.classList.remove('d-none');
      }

      function limpiarErroresVisuales() {
          alertBox.classList.add('d-none');
          document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
          document.querySelectorAll('.is-invalid-box').forEach(el => el.classList.remove('is-invalid-box'));
          document.querySelectorAll('.store-list-invalid').forEach(el => el.classList.remove('store-list-invalid'));
          document.querySelectorAll('.sc-field-error').forEach(el => el.remove());
      }

      function marcarCampoInvalido(el, mensaje, contenedor = null) {
          if (!el) return;
          if (el.id === 'location-preview') {
              el.classList.add('is-invalid-box');
          } else if (el.id === 'store-cards-list') {
              el.classList.add('store-list-invalid');
          } else {
              el.classList.add('is-invalid');
          }

          const target = contenedor || (el.closest('.input-group') || el);
          const parent = target.parentNode;
          if (parent && !parent.querySelector('.sc-field-error')) {
              const err = document.createElement('span');
              err.className = 'sc-field-error';
              err.innerHTML = `<i class="bi bi-exclamation-circle me-1"></i>${mensaje}`;
              target.insertAdjacentElement('afterend', err);
          }
      }

      function aplicarErroresServidor(errors, mensajeFallback) {
          limpiarErroresVisuales();
          if (!errors || typeof errors !== 'object') {
              mostrarAlerta(mensajeFallback || 'Revisa los campos obligatorios.');
              return;
          }

          const mapaCampos = {
              tienda_retiro_id:         { paso: 1, el: $('store-cards-list') },
              nombre_recibe:            { paso: 1, el: $('full-name') },
              telefono:                 { paso: 1, el: $('phone') },
              departamento:             { paso: 1, el: $('department') },
              ciudad:                   { paso: 1, el: $('city') },
              direccion_exacta:         { paso: 1, el: $('location-preview') },
              nombre_fiscal:            { paso: 2, el: $('fiscal-name') },
              rtn_fiscal:               { paso: 2, el: $('fiscal-rtn') },
              correo_fiscal:            { paso: 2, el: $('fiscal-email') },
              tarjeta_titular:          { paso: 3, el: $('card-holder') },
              tarjeta_numero:           { paso: 3, el: $('card-number'), cont: $('card-number-group') },
              tarjeta_expiracion:       { paso: 3, el: $('card-expiry') },
              tarjeta_cvv:              { paso: 3, el: $('card-cvv') },
              transferencia_banco:      { paso: 3, el: $('transfer-bank') },
              transferencia_referencia: { paso: 3, el: $('transfer-reference') },
              transferencia_titular:    { paso: 3, el: $('transfer-holder') },
              transferencia_fecha:      { paso: 3, el: $('transfer-date') },
          };

          const claves = Object.keys(errors);
          let pasoDestino = pasoActual;
          let primerEl = null;

          for (const clave of claves) {
              if (mapaCampos[clave]) {
                  pasoDestino = mapaCampos[clave].paso;
                  break;
              }
          }

          if (pasoDestino !== pasoActual) {
              irPaso(pasoDestino);
          }

          claves.forEach(clave => {
              const msg = Array.isArray(errors[clave]) ? errors[clave][0] : String(errors[clave]);
              const cfg = mapaCampos[clave];
              if (cfg && cfg.el) {
                  marcarCampoInvalido(cfg.el, msg, cfg.cont || null);
                  if (!primerEl) primerEl = cfg.el;
              }
          });

          const primerMensaje = claves.length
              ? (Array.isArray(errors[claves[0]]) ? errors[claves[0]][0] : String(errors[claves[0]]))
              : (mensajeFallback || 'Revisa los campos marcados en rojo.');

          mostrarAlerta(primerMensaje);
          if (primerEl) {
              primerEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
              if (typeof primerEl.focus === 'function') primerEl.focus();
          }
      }

      document.querySelectorAll('#checkout-form input, #checkout-form select').forEach(campo => {
          const evento = campo.tagName === 'SELECT' || campo.type === 'date' || campo.type === 'radio' ? 'change' : 'input';
          campo.addEventListener(evento, () => {
              campo.classList.remove('is-invalid');
              const grupo = campo.closest('.input-group') || campo;
              const err = grupo.parentNode?.querySelector('.sc-field-error');
              if (err) err.remove();
          });
      });

      function validarPaso1() {
          limpiarErroresVisuales();
          let primerInvalido = null;
          const esEnvio = document.querySelector('input[name="tipo_entrega"]:checked')?.value === 'envio';

          if (!esEnvio) {
              const tiendaSel = document.querySelector('input[name="tienda_retiro_id"]:checked');
              if (!tiendaSel) {
                  const listEl = $('store-cards-list');
                  marcarCampoInvalido(listEl, 'Selecciona una sucursal disponible para recoger tu pedido.');
                  mostrarAlerta('Debes elegir una sucursal de retiro.');
                  return false;
              }
              return true;
          }

          const nombre = $('full-name');
          if (!nombre.value.trim() || nombre.value.trim().length < 3) {
              marcarCampoInvalido(nombre, 'Ingresa el nombre completo de quien recibe (mínimo 3 caracteres).');
              primerInvalido = primerInvalido || nombre;
          }

          const telefono = $('phone');
          const telDigitos = telefono.value.replace(/\D/g, '');
          if (telDigitos.length < 8) {
              marcarCampoInvalido(telefono, 'Ingresa un número de teléfono válido de al menos 8 dígitos.');
              primerInvalido = primerInvalido || telefono;
          }

          const depto = $('department');
          if (!depto.value) {
              marcarCampoInvalido(depto, 'Selecciona un departamento habilitado.');
              primerInvalido = primerInvalido || depto;
          }

          const city = $('city');
          if (!city.value) {
              marcarCampoInvalido(city, 'Selecciona una ciudad o municipio.');
              primerInvalido = primerInvalido || city;
          }

          const lat = $('latitud').value.trim();
          const lng = $('longitud').value.trim();
          if (!lat || !lng) {
              const preview = $('location-preview');
              marcarCampoInvalido(preview, 'Abre el mapa y confirma tu punto exacto de entrega.');
              primerInvalido = primerInvalido || preview;
          }

          if (primerInvalido) {
              mostrarAlerta('Corrige los campos marcados en rojo para continuar.');
              primerInvalido.scrollIntoView({ behavior: 'smooth', block: 'center' });
              if (typeof primerInvalido.focus === 'function') primerInvalido.focus();
              return false;
          }
          return true;
      }

      function validarPaso2() {
          limpiarErroresVisuales();
          let primerInvalido = null;

          const fiscalName = $('fiscal-name');
          if (!fiscalName.value.trim() || fiscalName.value.trim().length < 3) {
              marcarCampoInvalido(fiscalName, 'Ingresa el nombre o razón social para la factura.');
              primerInvalido = primerInvalido || fiscalName;
          }

          const fiscalRtn = $('fiscal-rtn');
          const rtnVal = fiscalRtn.value.trim();
          if (rtnVal !== '' && !/^\d{14}$/.test(rtnVal)) {
              marcarCampoInvalido(fiscalRtn, 'El RTN debe tener exactamente 14 dígitos numéricos o quedar vacío para CF.');
              primerInvalido = primerInvalido || fiscalRtn;
          }

          const fiscalEmail = $('fiscal-email');
          const emailVal = fiscalEmail.value.trim();
          if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
              marcarCampoInvalido(fiscalEmail, 'Ingresa un correo electrónico válido.');
              primerInvalido = primerInvalido || fiscalEmail;
          }

          if (primerInvalido) {
              mostrarAlerta('Corrige los datos fiscales marcados en rojo antes de continuar.');
              primerInvalido.scrollIntoView({ behavior: 'smooth', block: 'center' });
              primerInvalido.focus();
              return false;
          }
          return true;
      }

      function validarPaso3() {
          limpiarErroresVisuales();
          let primerInvalido = null;
          const metodoPago = document.querySelector('input[name="metodo_pago"]:checked')?.value || 'tarjeta';

          if (metodoPago === 'tarjeta') {
              const titular = $('card-holder');
              if (!titular.value.trim() || titular.value.trim().length < 3) {
                  marcarCampoInvalido(titular, 'Ingresa el nombre del titular tal como aparece en la tarjeta.');
                  primerInvalido = primerInvalido || titular;
              }

              const numTarjetaEl = $('card-number');
              const numTarjeta = numTarjetaEl.value.replace(/\s+/g, '');
              if (numTarjeta.length < 15 || numTarjeta.length > 16) {
                  marcarCampoInvalido(numTarjetaEl, 'Ingresa un número de tarjeta válido (15 o 16 dígitos).', $('card-number-group'));
                  primerInvalido = primerInvalido || numTarjetaEl;
              }

              const expiracionEl = $('card-expiry');
              const expVal = expiracionEl.value.trim();
              if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(expVal)) {
                  marcarCampoInvalido(expiracionEl, 'Ingresa una fecha válida en formato MM/AA.');
                  primerInvalido = primerInvalido || expiracionEl;
              } else {
                  const [mesStr, anioStr] = expVal.split('/');
                  const mes = parseInt(mesStr, 10);
                  const anio = 2000 + parseInt(anioStr, 10);
                  const hoy = new Date();
                  const expDate = new Date(anio, mes, 0);
                  if (expDate < hoy) {
                      marcarCampoInvalido(expiracionEl, 'La tarjeta está vencida.');
                      primerInvalido = primerInvalido || expiracionEl;
                  }
              }

              const cvvEl = $('card-cvv');
              if (cvvEl.value.trim().length < 3) {
                  marcarCampoInvalido(cvvEl, 'Ingresa el código CVV (3 o 4 dígitos).');
                  primerInvalido = primerInvalido || cvvEl;
              }
          } else {
              const banco = $('transfer-bank');
              if (!banco.value) {
                  marcarCampoInvalido(banco, 'Selecciona el banco emisor.');
                  primerInvalido = primerInvalido || banco;
              }

              const referencia = $('transfer-reference');
              if (!referencia.value.trim() || referencia.value.trim().length < 4) {
                  marcarCampoInvalido(referencia, 'Ingresa el número de referencia o comprobante.');
                  primerInvalido = primerInvalido || referencia;
              }

              const titularCuenta = $('transfer-holder');
              if (!titularCuenta.value.trim() || titularCuenta.value.trim().length < 3) {
                  marcarCampoInvalido(titularCuenta, 'Ingresa el titular de la cuenta origen.');
                  primerInvalido = primerInvalido || titularCuenta;
              }

              const fechaTransf = $('transfer-date');
              if (!fechaTransf.value) {
                  marcarCampoInvalido(fechaTransf, 'Selecciona la fecha de la transferencia.');
                  primerInvalido = primerInvalido || fechaTransf;
              }
          }

          if (primerInvalido) {
              mostrarAlerta('Revisa y corrige los campos marcados en rojo para completar el pago.');
              primerInvalido.scrollIntoView({ behavior: 'smooth', block: 'center' });
              primerInvalido.focus();
              return false;
          }
          return true;
      }

      function poblarMunicipios(deptoId, seleccionado = '') {
          const selectCity = $('city');
          selectCity.innerHTML = '<option value="">Seleccionar ciudad / municipio</option>';
          const lista = MUNICIPIOS_POR_DEPTO[deptoId] || [];
          lista.forEach(m => {
              const opt = document.createElement('option');
              opt.value = m.nombre;
              opt.textContent = m.nombre;
              if (seleccionado && m.nombre.toLowerCase() === seleccionado.toLowerCase()) {
                  opt.selected = true;
              }
              selectCity.appendChild(opt);
          });
      }

      function marcarDeptoYMunicipio(nombreDepto, nombreMuni = '') {
          let deptoIdEncontrado = '';
          for (const opt of $('department').options) {
              if (opt.value && nombreDepto && nombreDepto.toLowerCase().includes(opt.value.toLowerCase())) {
                  $('department').value = opt.value;
                  $('department').classList.remove('is-invalid');
                  $('department').parentNode?.querySelector('.sc-field-error')?.remove();
                  deptoIdEncontrado = opt.dataset.id || '';
                  break;
              }
          }
          if (deptoIdEncontrado) {
              poblarMunicipios(deptoIdEncontrado, nombreMuni);
              if ($('city').value) {
                  $('city').classList.remove('is-invalid');
                  $('city').parentNode?.querySelector('.sc-field-error')?.remove();
              }
          }
      }

      async function centrarMapaEnZona(municipio, departamento) {
          if (!departamento) return;
          const consulta = municipio
              ? `${municipio}, ${departamento}, Honduras`
              : `${departamento}, Honduras`;
          try {
              const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(consulta)}`);
              const resultados = await res.json();
              if (resultados && resultados.length > 0) {
                  latSel = Number(parseFloat(resultados[0].lat).toFixed(6));
                  lngSel = Number(parseFloat(resultados[0].lon).toFixed(6));
                  $('modal-coords-texto').textContent = `Lat: ${latSel}, Lng: ${lngSel}`;
                  if (mapa && marcador) {
                      mapa.setView([latSel, lngSel], municipio ? 14 : 11);
                      marcador.setLatLng([latSel, lngSel]);
                      geocodificar(latSel, lngSel);
                  }
              }
          } catch (_) {}
      }

      const optInicial = $('department').options[$('department').selectedIndex];
      if (optInicial?.dataset?.id) {
          poblarMunicipios(optInicial.dataset.id, MUNICIPIO_INICIAL);
      }

      $('department').addEventListener('change', function () {
          const opt = this.options[this.selectedIndex];
          const deptoId = opt?.dataset?.id || '';
          poblarMunicipios(deptoId);
          centrarMapaEnZona('', this.value);
      });

      $('city').addEventListener('change', function () {
          centrarMapaEnZona(this.value, $('department').value);
      });

      fetch(API_DIRECCIONES, { headers: { Accept: 'application/json' } })
          .then(r => r.json())
          .then(json => {
              if (!json.ok || !json.direcciones?.length) return;
              $('saved-addresses-wrapper').classList.remove('d-none');
              const idActual = Number($('direccion_id').value || 0);
              json.direcciones.forEach(dir => {
                  const card = document.createElement('div');
                  card.className = 'saved-address-card d-flex justify-content-between align-items-center' + (Number(dir.id) === idActual ? ' active' : '');
                  card.innerHTML = `<div><strong class="d-block text-dark">${dir.alias}</strong><small class="text-muted">${dir.direccion_detalle}</small></div><span class="badge bg-dark rounded-0">Usar</span>`;
                  card.onclick = () => {
                      document.querySelectorAll('.saved-address-card').forEach(c => c.classList.remove('active'));
                      card.classList.add('active');
                      $('direccion_id').value = dir.id;
                      $('latitud').value = dir.latitud || '';
                      $('longitud').value = dir.longitud || '';
                      $('street').value = dir.direccion_detalle;
                      $('referencia').value = dir.referencia || '';
                      if (dir.telefono) {
                          $('phone').value = dir.telefono;
                          $('phone').classList.remove('is-invalid');
                          $('phone').parentNode?.querySelector('.sc-field-error')?.remove();
                      }
                      if (dir.departamento_nombre) {
                          marcarDeptoYMunicipio(dir.departamento_nombre, dir.municipio_nombre || '');
                      }
                      if (dir.latitud && dir.longitud) {
                          latSel = Number(dir.latitud);
                          lngSel = Number(dir.longitud);
                          $('location-preview').classList.remove('is-invalid-box');
                          $('location-preview').parentNode?.querySelector('.sc-field-error')?.remove();
                      }
                      $('location-preview').classList.add('selected');
                      $('location-title').innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> ${dir.direccion_detalle}`;
                      $('location-coords').textContent = dir.latitud ? `Coordenadas: ${dir.latitud}, ${dir.longitud}` : 'Dirección guardada';
                  };
                  $('saved-addresses-list').appendChild(card);
              });
          }).catch(() => {});

      async function geocodificar(lat, lng) {
          latSel = Number(lat.toFixed(6));
          lngSel = Number(lng.toFixed(6));
          $('modal-coords-texto').textContent = `Lat: ${latSel}, Lng: ${lngSel}`;
          $('modal-direccion-texto').textContent = 'Buscando dirección...';
          try {
              const res = await fetch(`${API_REVERSE}?lat=${latSel}&lng=${lngSel}`, { headers: { Accept: 'application/json' } });
              const json = await res.json();
              if (json.ok && json.data) ({ direccion: dirDet, ciudad: ciudadDet, departamento: deptoDet } = json.data);
          } catch (_) {
              dirDet = `Coordenadas (${latSel}, ${lngSel})`;
          }
          $('modal-direccion-texto').textContent = dirDet;
      }

      function inicializarMapa() {
          if (!mapa) {
              mapa = L.map('mapa-entrega').setView([latSel, lngSel], 14);
              L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                  maxZoom: 19,
                  attribution: '&copy; OpenStreetMap'
              }).addTo(mapa);
              marcador = L.marker([latSel, lngSel], { draggable: true }).addTo(mapa);
              marcador.on('dragend', () => geocodificar(marcador.getLatLng().lat, marcador.getLatLng().lng));
              mapa.on('click', e => {
                  marcador.setLatLng(e.latlng);
                  geocodificar(e.latlng.lat, e.latlng.lng);
              });
              geocodificar(latSel, lngSel);
          } else {
              mapa.setView([latSel, lngSel], 14);
              marcador.setLatLng([latSel, lngSel]);
              geocodificar(latSel, lngSel);
          }
          setTimeout(() => mapa.invalidateSize(), 250);
          setTimeout(() => mapa.invalidateSize(), 600);
      }

      $('modalMapaEntrega').addEventListener('shown.bs.modal', inicializarMapa);
      document.querySelector('[data-bs-target="#modalMapaEntrega"]')?.addEventListener('click', () => {
          setTimeout(inicializarMapa, 300);
      });

      $('btn-gps').onclick = () => navigator.geolocation?.getCurrentPosition(
          pos => {
              mapa.setView([pos.coords.latitude, pos.coords.longitude], 16);
              marcador.setLatLng([pos.coords.latitude, pos.coords.longitude]);
              geocodificar(pos.coords.latitude, pos.coords.longitude);
          },
          () => alert('No se pudo obtener tu ubicación GPS.')
      );

      $('btn-confirmar-ubicacion').onclick = () => {
          $('direccion_id').value = '';
          document.querySelectorAll('.saved-address-card').forEach(c => c.classList.remove('active'));
          $('latitud').value = latSel;
          $('longitud').value = lngSel;
          $('street').value = dirDet;
          if (deptoDet) {
              marcarDeptoYMunicipio(deptoDet, ciudadDet);
          }
          $('location-preview').classList.remove('is-invalid-box');
          $('location-preview').parentNode?.querySelector('.sc-field-error')?.remove();
          $('location-preview').classList.add('selected');
          $('location-title').innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> ${dirDet}`;
          $('location-coords').textContent = `Coordenadas registradas: ${latSel}, ${lngSel}`;
      };

      document.querySelectorAll('input[name="tienda_retiro_id"]').forEach(radio => {
          radio.addEventListener('change', () => {
              $('store-cards-list')?.classList.remove('store-list-invalid');
              $('store-cards-list')?.parentNode?.querySelector('.sc-field-error')?.remove();

              document.querySelectorAll('.store-pickup-card').forEach(card => {
                  card.classList.remove('border-dark', 'border-2');
                  card.style.background = '#fff';
                  card.querySelector('.store-selected-badge')?.classList.add('d-none');
              });

              const cardActiva = radio.closest('.store-pickup-card');
              if (cardActiva) {
                  cardActiva.classList.add('border-dark', 'border-2');
                  cardActiva.style.background = '#fafafa';
                  cardActiva.querySelector('.store-selected-badge')?.classList.remove('d-none');
              }
          });
      });

      document.querySelectorAll('input[name="tipo_entrega"]').forEach(r => r.onchange = () => {
          limpiarErroresVisuales();
          const envio = r.value === 'envio';
          $('address-fields').classList.toggle('d-none', !envio);
          $('pickup-message').classList.toggle('d-none', envio);
          document.querySelectorAll('[name="tipo_entrega"]').forEach(x => x.closest('.sc-choice').classList.remove('selected'));
          r.closest('.sc-choice').classList.add('selected');
      });

      document.querySelectorAll('input[name="metodo_pago"]').forEach(r => r.onchange = () => {
          limpiarErroresVisuales();
          document.querySelectorAll('[name="metodo_pago"]').forEach(x => x.closest('.sc-choice').classList.remove('selected'));
          r.closest('.sc-choice').classList.add('selected');

          const esTarjeta = r.value === 'tarjeta';
          $('form-tarjeta').classList.toggle('d-none', !esTarjeta);
          $('form-transferencia').classList.toggle('d-none', esTarjeta);
      });

      $('fiscal-rtn').addEventListener('input', e => {
          e.target.value = e.target.value.replace(/\D/g, '').slice(0, 14);
      });

      $('card-number').addEventListener('input', e => {
          const digitos = e.target.value.replace(/\D/g, '').slice(0, 16);
          e.target.value = digitos.replace(/(.{4})/g, '$1 ').trim();
      });

      $('card-expiry').addEventListener('input', e => {
          let val = e.target.value.replace(/\D/g, '').slice(0, 4);
          if (val.length >= 3) val = val.slice(0, 2) + '/' + val.slice(2);
          e.target.value = val;
      });

      $('card-cvv').addEventListener('input', e => {
          e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4);
      });

      const titulosPaso = {
          1: ['¿Cómo quieres recibir tu compra?', 'Escoge una dirección guardada o marca tu punto exacto en el mapa.'],
          2: ['Datos para tu Factura SAR', 'Completa la información fiscal con la que se emitirá tu comprobante.'],
          3: ['Método y datos de pago', 'Ingresa los datos de tu tarjeta o el comprobante de tu transferencia bancaria.']
      };

      function irPaso(p) {
          pasoActual = p;
          limpiarErroresVisuales();
          document.querySelectorAll('.form-step').forEach(s => s.classList.toggle('d-none', Number(s.dataset.step) !== p));
          document.querySelectorAll('[data-step-indicator]').forEach(i => i.classList.toggle('active', Number(i.dataset.stepIndicator) <= p));
          $('current-step').textContent = String(p).padStart(2, '0');
          $('step-title').textContent = titulosPaso[p][0];
          $('step-intro').textContent = titulosPaso[p][1];
          $('prev-btn').classList.toggle('d-none', p === 1);
          $('next-btn').innerHTML = p === 3 ? 'Confirmar y generar factura <i class="bi bi-check2-circle"></i>' : 'Continuar <i class="bi bi-arrow-right"></i>';
      }

      $('prev-btn').onclick = () => { if (pasoActual > 1) irPaso(pasoActual - 1); };
      $('next-btn').onclick = async () => {
          if (pasoActual === 1) {
              if (!validarPaso1()) return;
              return irPaso(2);
          }

          if (pasoActual === 2) {
              if (!validarPaso2()) return;
              return irPaso(3);
          }

          if (!validarPaso3()) return;

          const metodoPago = document.querySelector('input[name="metodo_pago"]:checked')?.value || 'tarjeta';
          const ref = $('referencia').value.trim();
          const dirBase = $('street').value.trim();
          const tipoEntrega = document.querySelector('input[name="tipo_entrega"]:checked')?.value === 'envio' ? 'DOMICILIO' : 'RETIRO_TIENDA';
          const tiendaRetiroId = document.querySelector('input[name="tienda_retiro_id"]:checked')?.value || null;

          const payload = {
              tipo_entrega:     tipoEntrega,
              tienda_retiro_id: tipoEntrega === 'RETIRO_TIENDA' ? tiendaRetiroId : null,
              direccion_id:     $('direccion_id').value || null,
              nombre_recibe:    $('full-name').value.trim(),
              telefono:         $('phone').value.trim(),
              departamento:     $('department').value,
              ciudad:           $('city').value,
              direccion_exacta: ref ? `${dirBase} (Ref: ${ref})` : dirBase,
              latitud:          $('latitud').value || null,
              longitud:         $('longitud').value || null,
              es_principal:     $('es-principal-check').checked,
              nombre_fiscal:    $('fiscal-name').value.trim(),
              rtn_fiscal:       $('fiscal-rtn').value.trim(),
              correo_fiscal:    $('fiscal-email').value.trim(),
              metodo_pago:      metodoPago,
              tarjeta_titular:       metodoPago === 'tarjeta' ? $('card-holder').value.trim() : null,
              tarjeta_numero:        metodoPago === 'tarjeta' ? $('card-number').value.replace(/\s+/g, '') : null,
              tarjeta_expiracion:    metodoPago === 'tarjeta' ? $('card-expiry').value.trim() : null,
              tarjeta_cvv:           metodoPago === 'tarjeta' ? $('card-cvv').value.trim() : null,
              transferencia_banco:      metodoPago === 'transferencia' ? $('transfer-bank').value : null,
              transferencia_referencia: metodoPago === 'transferencia' ? $('transfer-reference').value.trim() : null,
              transferencia_titular:    metodoPago === 'transferencia' ? $('transfer-holder').value.trim() : null,
              transferencia_fecha:      metodoPago === 'transferencia' ? $('transfer-date').value : null,
          };

          $('next-btn').disabled = true;
          $('next-btn').textContent = 'Procesando pedido...';
          try {
              const resp = await fetch("{{ route('checkout.procesar') }}", {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                  body: JSON.stringify(payload)
              });
              const data = await resp.json();
              if (!resp.ok || !data.ok) {
                  aplicarErroresServidor(data.errors, data.mensaje);
                  return;
              }
              window.location.href = data.redirect_url;
          } catch (_) {
              mostrarAlerta('Error de conexión al procesar la compra.');
          } finally {
              $('next-btn').disabled = false;
              $('next-btn').innerHTML = 'Confirmar y generar factura <i class="bi bi-check2-circle"></i>';
          }
      };
  });
  </script>
</body>
</html>