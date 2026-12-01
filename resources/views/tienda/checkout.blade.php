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
</head>
<body>
  <div class="ad-promo">Envíos a Honduras · Retiro en tienda · Facturación SAR</div>

  <header class="ad-header">
    <div class="container-xl d-flex justify-content-between align-items-center">
      <a class="ad-brand" href="{{ route('inicio') }}"><i class="bi bi-lightning-charge-fill me-1"></i> Sport Center</a>
      <a href="{{ route('carrito.index') }}" class="text-dark fw-bold small text-uppercase text-decoration-underline">
        <i class="bi bi-arrow-left me-1"></i> Volver al carrito
      </a>
    </div>
  </header>

  <main class="container-xl py-4 py-lg-5">
    <div class="mb-3">
      <div class="text-uppercase small fw-bold" style="color: #767677; letter-spacing: 0.1em;">Proceso de compra</div>
      <h1 class="ad-title mb-1">FINALIZAR COMPRA</h1>
      <p class="text-muted mb-0">Completa tus datos para preparar tus pedidos por sucursal.</p>
    </div>

    <div class="ad-steps" aria-label="Pasos del checkout">
      <div class="ad-step-pill active" data-step-indicator="1">1. Entrega</div>
      <i class="bi bi-arrow-right"></i>
      <div class="ad-step-pill" data-step-indicator="2">2. Datos fiscales</div>
      <i class="bi bi-arrow-right"></i>
      <div class="ad-step-pill" data-step-indicator="3">3. Pago</div>
    </div>

    <div class="row g-4 align-items-start">
      <section class="col-lg-8" aria-label="Formulario de compra">
        <div class="ad-box">
          <div class="border-bottom pb-3 mb-4">
            <div class="small fw-bold text-uppercase" style="color: #767677; letter-spacing: 0.1em;">
              PASO <span id="current-step">01</span> DE 03
            </div>
            <h2 class="h4 fw-bold text-uppercase mb-1" id="step-title">¿Cómo quieres recibir tu compra?</h2>
            <p class="text-muted small mb-0" id="step-intro">Escoge una dirección guardada o marca tu punto exacto en el mapa.</p>
          </div>

          <form id="checkout-form" novalidate>
            <section class="form-step" data-step="1" aria-label="Entrega">
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="ad-choice selected" for="delivery-home">
                    <input type="radio" name="tipo_entrega" id="delivery-home" value="envio" checked>
                    <div>
                      <strong class="text-uppercase d-block"><i class="bi bi-truck me-1"></i> Envío a domicilio</strong>
                      <small class="text-muted">Marca tu ubicación exacta en el mapa.</small>
                    </div>
                    <i class="bi bi-check-lg fs-5"></i>
                  </label>
                </div>
                <div class="col-md-6">
                  <label class="ad-choice" for="delivery-store">
                    <input type="radio" name="tipo_entrega" id="delivery-store" value="retiro_tienda">
                    <div>
                      <strong class="text-uppercase d-block"><i class="bi bi-shop me-1"></i> Retiro en tienda</strong>
                      <small class="text-muted">Recoge en cada sucursal asignada.</small>
                    </div>
                    <i class="bi bi-check-lg fs-5"></i>
                  </label>
                </div>
              </div>

              <div id="address-fields">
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
                      <button type="button" class="ad-btn-black flex-shrink-0" style="height: 40px;" data-bs-toggle="modal" data-bs-target="#modalMapaEntrega">
                        <i class="bi bi-geo-alt-fill"></i> Abrir mapa
                      </button>
                    </div>

                    <input type="hidden" id="direccion_id" value="{{ $direccionPrincipal->id ?? '' }}">
                    <input type="hidden" id="latitud" value="{{ $direccionPrincipal->latitud ?? '' }}">
                    <input type="hidden" id="longitud" value="{{ $direccionPrincipal->longitud ?? '' }}">
                    <input type="hidden" id="street" value="{{ $direccionPrincipal->direccion_detalle ?? '' }}">
                  </div>

                  <div class="col-md-6">
                    <label for="department" class="form-label">Departamento *</label>
                    @php $deptoActual = $direccionPrincipal->departamento_nombre ?? ''; @endphp
                    <select id="department" class="form-select">
                      <option value="">Seleccionar departamento</option>
                      <option {{ str_contains($deptoActual, 'Francisco Morazán') ? 'selected' : '' }}>Francisco Morazán</option>
                      <option {{ str_contains($deptoActual, 'Cortés') ? 'selected' : '' }}>Cortés</option>
                      <option {{ str_contains($deptoActual, 'Atlántida') ? 'selected' : '' }}>Atlántida</option>
                      <option {{ str_contains($deptoActual, 'Comayagua') ? 'selected' : '' }}>Comayagua</option>
                      <option>Otro departamento</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label for="city" class="form-label">Ciudad / municipio *</label>
                    <input id="city" class="form-control" placeholder="Ej. Tegucigalpa" maxlength="100"
                           value="{{ $direccionPrincipal->municipio_nombre ?? '' }}">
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

              <div id="pickup-message" class="alert rounded-0 d-none" style="background: #eceff1; color: #000;">
                <i class="bi bi-info-circle me-1"></i> Retirarás tu pedido directamente en la sucursal asignada.
              </div>
            </section>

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
                  <input class="form-control" id="fiscal-rtn" placeholder="Ej. 08011999123456" inputmode="numeric" maxlength="20"
                         value="{{ $usuario->cliente?->rtn ?? $usuario->rtn ?? '' }}">
                </div>
                <div class="col-12">
                  <label class="form-label" for="fiscal-email">Correo para confirmación *</label>
                  <input class="form-control" id="fiscal-email" type="email" placeholder="correo@ejemplo.com" maxlength="150"
                         value="{{ $usuario->email ?? '' }}">
                </div>
              </div>
            </section>

            <section class="form-step d-none" data-step="3" aria-label="Pago">
              <div class="small fw-bold text-uppercase mb-3" style="letter-spacing: 0.08em;">Selecciona un método de pago</div>
              <div class="d-grid gap-2">
                <label class="ad-choice selected" for="pay-card">
                  <input type="radio" name="metodo_pago" id="pay-card" value="tarjeta" checked>
                  <div><strong class="text-uppercase d-block"><i class="bi bi-credit-card-2-front me-2"></i>Tarjeta</strong><small class="text-muted">Pago electrónico</small></div>
                  <i class="bi bi-check-lg fs-5"></i>
                </label>
                <label class="ad-choice" for="pay-transfer">
                  <input type="radio" name="metodo_pago" id="pay-transfer" value="transferencia">
                  <div><strong class="text-uppercase d-block"><i class="bi bi-bank me-2"></i>Transferencia bancaria</strong><small class="text-muted">Referencia bancaria</small></div>
                  <i class="bi bi-check-lg fs-5"></i>
                </label>
                <label class="ad-choice" for="pay-delivery">
                  <input type="radio" name="metodo_pago" id="pay-delivery" value="contra_entrega">
                  <div><strong class="text-uppercase d-block"><i class="bi bi-cash-coin me-2"></i>Contra entrega</strong><small class="text-muted">Pago al recibir</small></div>
                  <i class="bi bi-check-lg fs-5"></i>
                </label>
              </div>
            </section>

            <div id="form-alert" class="alert alert-warning rounded-0 mt-3 d-none" role="alert"></div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
              <button id="prev-btn" type="button" class="ad-btn-white d-none"><i class="bi bi-arrow-left"></i> Anterior</button>
              <button id="next-btn" type="button" class="ad-btn-black ms-auto">Continuar <i class="bi bi-arrow-right"></i></button>
            </div>
          </form>
        </div>
      </section>

      <aside class="col-lg-4" aria-label="Resumen de compra">
        <div class="ad-box">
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
                <div class="d-flex justify-content-between small mb-2">
                  <div>
                    <strong class="d-block">{{ $item['nombre'] }}</strong>
                    <span class="text-muted">{{ $item['talla'] }} · {{ $item['color'] }} · {{ $item['cantidad'] }} unid.</span>
                  </div>
                  <span class="fw-bold">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</span>
                </div>
              @endforeach
            </div>
          @endforeach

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
          <button type="button" class="ad-btn-white" style="height: 40px;" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="ad-btn-black" style="height: 40px;" id="btn-confirmar-ubicacion" data-bs-dismiss="modal"><i class="bi bi-check2-circle"></i> Confirmar ubicación</button>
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
      let pasoActual = 1, mapa = null, marcador = null;
      let latSel = {{ (float) ($direccionPrincipal->latitud ?? 14.0723) }};
      let lngSel = {{ (float) ($direccionPrincipal->longitud ?? -87.1921) }};
      let dirDet = @json($direccionPrincipal->direccion_detalle ?? 'Tegucigalpa, Francisco Morazán, Honduras');
      let ciudadDet = @json($direccionPrincipal->municipio_nombre ?? 'Distrito Central');
      let deptoDet = @json($direccionPrincipal->departamento_nombre ?? 'Francisco Morazán');

      const $ = id => document.getElementById(id);
      const alertBox = $('form-alert');

      function marcarDepto(nombre) {
          for (const opt of $('department').options) {
              if (opt.value && nombre.toLowerCase().includes(opt.value.toLowerCase())) {
                  $('department').value = opt.value;
                  break;
              }
          }
      }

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
                      if (dir.telefono) $('phone').value = dir.telefono;
                      if (dir.municipio_nombre) $('city').value = dir.municipio_nombre;
                      if (dir.departamento_nombre) marcarDepto(dir.departamento_nombre);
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
          $('city').value = ciudadDet;
          marcarDepto(deptoDet);
          $('location-preview').classList.add('selected');
          $('location-title').innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> ${dirDet}`;
          $('location-coords').textContent = `Coordenadas registradas: ${latSel}, ${lngSel}`;
      };

      document.querySelectorAll('input[name="tipo_entrega"]').forEach(r => r.onchange = () => {
          const envio = r.value === 'envio';
          $('address-fields').classList.toggle('d-none', !envio);
          $('pickup-message').classList.toggle('d-none', envio);
          document.querySelectorAll('[name="tipo_entrega"]').forEach(x => x.closest('.ad-choice').classList.remove('selected'));
          r.closest('.ad-choice').classList.add('selected');
      });

      document.querySelectorAll('input[name="metodo_pago"]').forEach(r => r.onchange = () => {
          document.querySelectorAll('[name="metodo_pago"]').forEach(x => x.closest('.ad-choice').classList.remove('selected'));
          r.closest('.ad-choice').classList.add('selected');
      });

      function irPaso(p) {
          pasoActual = p;
          alertBox.classList.add('d-none');
          document.querySelectorAll('.form-step').forEach(s => s.classList.toggle('d-none', Number(s.dataset.step) !== p));
          document.querySelectorAll('[data-step-indicator]').forEach(i => i.classList.toggle('active', Number(i.dataset.stepIndicator) <= p));
          $('current-step').textContent = String(p).padStart(2, '0');
          $('prev-btn').classList.toggle('d-none', p === 1);
          $('next-btn').innerHTML = p === 3 ? 'Confirmar y generar factura <i class="bi bi-check2-circle"></i>' : 'Continuar <i class="bi bi-arrow-right"></i>';
      }

      $('prev-btn').onclick = () => { if (pasoActual > 1) irPaso(pasoActual - 1); };
      $('next-btn').onclick = async () => {
          if (pasoActual < 3) return irPaso(pasoActual + 1);

          const ref = $('referencia').value.trim();
          const dirBase = $('street').value.trim();
          const payload = {
              tipo_entrega:     document.querySelector('input[name="tipo_entrega"]:checked')?.value === 'envio' ? 'DOMICILIO' : 'RETIRO_TIENDA',
              direccion_id:     $('direccion_id').value || null,
              nombre_recibe:    $('full-name').value.trim(),
              telefono:         $('phone').value.trim(),
              departamento:     $('department').value,
              ciudad:           $('city').value.trim(),
              direccion_exacta: ref ? `${dirBase} (Ref: ${ref})` : dirBase,
              latitud:          $('latitud').value || null,
              longitud:         $('longitud').value || null,
              es_principal:     $('es-principal-check').checked,
              nombre_fiscal:    $('fiscal-name').value.trim(),
              rtn_fiscal:       $('fiscal-rtn').value.trim(),
              correo_fiscal:    $('fiscal-email').value.trim(),
              metodo_pago:      document.querySelector('input[name="metodo_pago"]:checked')?.value || 'tarjeta',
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
                  alertBox.textContent = data.mensaje || 'Revisa los campos obligatorios.';
                  alertBox.classList.remove('d-none');
                  return;
              }
              window.location.href = data.redirect_url;
          } catch (_) {
              alertBox.textContent = 'Error de conexión al procesar la compra.';
              alertBox.classList.remove('d-none');
          } finally {
              $('next-btn').disabled = false;
              $('next-btn').innerHTML = 'Confirmar y generar factura <i class="bi bi-check2-circle"></i>';
          }
      };
  });
  </script>
</body>
</html>