document.addEventListener('DOMContentLoaded', () => {
    const configEl = document.getElementById('checkoutConfig');
    if (!configEl) return;

    const API_REVERSE = configEl.dataset.apiReverse;
    const API_DIRECCIONES = configEl.dataset.apiDirecciones;
    const URL_PROCESAR = configEl.dataset.urlProcesar;
    const CSRF_TOKEN = configEl.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let MUNICIPIOS_POR_DEPTO = {};
    try {
        MUNICIPIOS_POR_DEPTO = JSON.parse(configEl.dataset.municipios || '{}');
    } catch (_) {
        MUNICIPIOS_POR_DEPTO = {};
    }

    const MUNICIPIO_INICIAL = configEl.dataset.municipioInicial || '';

    let pasoActual = 1;
    let mapa = null;
    let marcador = null;
    let latSel = parseFloat(configEl.dataset.latInicial || '14.0723') || 14.0723;
    let lngSel = parseFloat(configEl.dataset.lngInicial || '-87.1921') || -87.1921;
    let dirDet = configEl.dataset.dirInicial || 'Tegucigalpa, Francisco Morazán, Honduras';
    let ciudadDet = configEl.dataset.ciudadInicial || 'Distrito Central';
    let deptoDet = configEl.dataset.deptoInicial || 'Francisco Morazán';

    const $ = id => document.getElementById(id);
    const alertBox = $('form-alert');

    function mostrarAlerta(msg) {
        if (!alertBox) return;
        alertBox.innerHTML = `<i class="bi bi-exclamation-circle-fill me-1"></i> ${msg}`;
        alertBox.classList.remove('d-none');
    }

    function limpiarErroresVisuales() {
        alertBox?.classList.add('d-none');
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
            empresa_envio_id: {paso: 1, el: $('empresa-envio')},
            tienda_retiro_id:         { paso: 1, el: $('store-cards-list') },
            nombre_recibe:            { paso: 1, el: $('full-name') },
            telefono:                 { paso: 1, el: $('phone') },
            departamento:             { paso: 1, el: $('department') },
            ciudad:                   { paso: 1, el: $('city') },
            direccion_exacta:         { paso: 1, el: $('location-preview') },
            nombre_fiscal:            { paso: 2, el: $('fiscal-name') },
            rtn_fiscal:               { paso: 2, el: $('fiscal-rtn') },
            correo_fiscal:            { paso: 2, el: $('fiscal-email') },
            tarjeta:                  {paso: 3, el: $('card-number')},
            transferencia_referencia: {paso: 3, el: $('transfer-reference')},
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
            grupo.parentNode?.querySelector('.sc-field-error')?.remove();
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

    //aqui empezaba causa sin tarjetas de prueba auuuuuuuu
    function detectarTarjeta(numero) {
        const n = numero.replace(/\D/g, ''), prefijo = Number(n.slice(0, 4));

        if (/^4/.test(n)) return {tipo: 'VISA', longitud: 16, cvv: 3};
        if (/^5[1-5]/.test(n) || (n.length >= 4 && prefijo >= 2221 && prefijo <= 2720)) return {tipo: 'MASTERCARD', longitud: 16, cvv: 3};
        if (/^(34|37)/.test(n)) return {tipo: 'AMEX', longitud: 15, cvv: 4};

        return null;
    }

    function validarLuhn(numero) {
        if (!/^\d+$/.test(numero)) return false;

        const suma = numero.split('').reverse().reduce((total, digito, indice) => {
            const valor = Number(digito) * (indice % 2 === 1 ? 2 : 1);
            return total + (valor > 9 ? valor - 9 : valor);
        }, 0);

        return suma % 10 === 0;
    }

    function actualizarTarjeta() {
        const campo = $('card-number'), marca = $('card-brand'), estado = $('card-status');
        const numero = campo.value.replace(/\D/g, '').slice(0, 19), tipo = detectarTarjeta(numero);

        campo.value = tipo?.tipo === 'AMEX' ? [numero.slice(0, 4), numero.slice(4, 10), numero.slice(10)].filter(Boolean).join(' ') : numero.replace(/(.{4})/g, '$1 ').trim();
        campo.classList.remove('is-valid', 'is-invalid');
        estado.className = 'small d-block mt-1 text-muted';
        estado.textContent = '';

        const marcas = {
            VISA: '<strong class="text-primary fst-italic">VISA</strong>',
            MASTERCARD: '<span class="badge text-bg-danger rounded-pill">MC</span>',
            AMEX: '<span class="badge text-bg-primary">AMEX</span>'
        };

        marca.innerHTML = tipo ? marcas[tipo.tipo] : '<i class="bi bi-credit-card"></i>';

        if (!numero.length) return;

        if (!tipo && numero.length >= 4) {
            campo.classList.add('is-invalid');
            estado.className = 'small d-block mt-1 text-danger';
            estado.textContent = 'Tipo de tarjeta no reconocido.';
        } else if (tipo && numero.length >= tipo.longitud) {
            const valido = numero.length === tipo.longitud && validarLuhn(numero);

            campo.classList.add(valido ? 'is-valid' : 'is-invalid');
            estado.className = `small d-block mt-1 text-${valido ? 'success' : 'danger'}`;
            estado.textContent = valido ? `${tipo.tipo} · Formato válido` : 'Número de tarjeta inválido.';
        } else {
            estado.textContent = tipo ? `${tipo.tipo} · Completa el número.` : 'Ingresa el número de tarjeta.';
        }
    }

    function validarPaso3() {
        limpiarErroresVisuales();
        let primerInvalido = null;
        const metodoPago = document.querySelector('input[name="metodo_pago"]:checked')?.value || 'tarjeta';

        function error(campo, mensaje) {
            marcarCampoInvalido(campo, mensaje);
            primerInvalido = primerInvalido || campo;
        }

        if (metodoPago === 'tarjeta') {
            const titular = $('card-holder'), campo = $('card-number'), vencimiento = $('card-expiry'), cvv = $('card-cvv');
            const numero = campo.value.replace(/\D/g, ''), tipo = detectarTarjeta(numero);

            if (titular.value.trim().length < 3) error(titular, 'Ingresa el nombre del titular.');

            if (!tipo || numero.length !== tipo.longitud || !validarLuhn(numero)) {
                error(campo, 'Ingresa un número de tarjeta válido.');
            }

            const fecha = vencimiento.value.match(/^(\d{2})\/(\d{2})$/);
            const hoy = new Date();

            if (!fecha || Number(fecha[1]) < 1 || Number(fecha[1]) > 12) {
                error(vencimiento, 'Ingresa una fecha válida en formato MM/AA.');
            } else {
                const anio = 2000 + Number(fecha[2]), mes = Number(fecha[1]);
                const limite = new Date(anio, mes, 1);

                if (limite <= hoy) error(vencimiento, 'La tarjeta se encuentra vencida.');
            }

            if (!tipo || !new RegExp(`^\\d{${tipo.cvv}}$`).test(cvv.value)) {
                error(cvv, `Ingresa un código de seguridad de ${tipo?.cvv || 3} dígitos.`);
            }
        } else {
            const referencia = $('transfer-reference');

            if (!referencia.value.trim() || referenciaValidada !== referencia.value.trim().toUpperCase()) {
                error(referencia, 'Ingresa una referencia bancaria válida y verificada.');
            }
        }

        if (primerInvalido) {
            mostrarAlerta('Revisa y corrige los campos marcados en rojo para completar el pago.');
            primerInvalido.scrollIntoView({behavior: 'smooth', block: 'center'});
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
            opt.dataset.id = m.id;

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

    if (API_DIRECCIONES) {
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
    }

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

    //otro aqui
    $('card-number').addEventListener('input', actualizarTarjeta);

    $('card-expiry').addEventListener('input', e => {
        const numero = e.target.value.replace(/\D/g, '').slice(0, 4);
        e.target.value = numero.length > 2 ? numero.slice(0, 2) + '/' + numero.slice(2) : numero;
    });

    $('card-cvv').addEventListener('input', e => {
        e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4);
    });

    let temporizadorReferencia, peticionReferencia, referenciaValidada = '';

    $('transfer-reference').addEventListener('input', () => {
        clearTimeout(temporizadorReferencia);
        peticionReferencia?.abort();

        const campo = $('transfer-reference'), mensaje = $('transfer-message');
        const referencia = campo.value.trim().toUpperCase();

        referenciaValidada = '';
        campo.classList.remove('is-valid', 'is-invalid');
        mensaje.className = 'small mt-2 d-none';

        if (referencia.length < 10) return;

        temporizadorReferencia = setTimeout(async () => {
            peticionReferencia = new AbortController();

            mensaje.className = 'small mt-2 text-muted';
            mensaje.textContent = 'Verificando referencia bancaria...';

            try {
                const respuesta = await fetch(configEl.dataset.urlTransferencia, {
                    method: 'POST',
                    headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN},
                    body: JSON.stringify({referencia, ...datosEntrega()}),
                    signal: peticionReferencia.signal
                });

                const datos = await respuesta.json();

                if (campo.value.trim().toUpperCase() !== referencia) return;

                if (!respuesta.ok || !datos.ok) throw new Error(datos.mensaje || datos.message || 'Referencia no válida.');

                referenciaValidada = referencia;
                campo.classList.add('is-valid');
                mensaje.className = 'small mt-2 text-success';
                mensaje.textContent = datos.mensaje;
            } catch (error) {
                if (error.name === 'AbortError' || campo.value.trim().toUpperCase() !== referencia) return;

                campo.classList.add('is-invalid');
                mensaje.className = 'small mt-2 text-danger';
                mensaje.textContent = error.message;
            }
        }, 500);
    });

    function sincronizarMetodoPago() {
        const tarjeta = document.querySelector('input[name="metodo_pago"]:checked')?.value === 'tarjeta';

        $('form-tarjeta').classList.toggle('d-none', !tarjeta);
        $('form-transferencia').classList.toggle('d-none', tarjeta);
    }

    sincronizarMetodoPago();
    window.addEventListener('pageshow', sincronizarMetodoPago);

    //seleccion de empresa y calculo de entrega
    const empresasEnvio = JSON.parse(configEl.dataset.empresasEnvio || '[]');
    const monedaEnvio = valor => 'L ' + Number(valor).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    let claveEnvioAnterior = null;

    function datosEntrega() {
        const domicilio = document.querySelector('input[name="tipo_entrega"]:checked')?.value === 'envio';

        return {
            tipo_entrega: domicilio ? 'DOMICILIO' : 'RETIRO_TIENDA',
            empresa_envio_id: domicilio ? $('empresa-envio').value || null : null,
            direccion_id: domicilio ? $('direccion_id').value || null : null,
            departamento: $('department').value,
            ciudad: $('city').value
        };
    }

    function actualizarEntrega() {
        const datos = datosEntrega(), domicilio = datos.tipo_entrega === 'DOMICILIO';
        const selector = $('empresa-envio'), seleccion = selector.value;
        const municipioDestino = $('city').selectedOptions[0]?.dataset.id || '';
        const municipioOrigen = configEl.dataset.municipioOrigen || '';
        const ubicacionValida = Boolean(municipioDestino && municipioOrigen);
        const mismaCiudad = ubicacionValida && String(municipioDestino) === String(municipioOrigen);
        const tipo = mismaCiudad ? 'LOCAL' : 'NACIONAL';
        const costo = domicilio && ubicacionValida ? (mismaCiudad ? 80 : 150) : 0;
        const total = Math.round((Number(configEl.dataset.totalProductos) + costo) * 100) / 100;

        $('selector-empresa-envio').classList.toggle('d-none', !domicilio);
        selector.replaceChildren(new Option('Seleccionar empresa', ''));

        if (domicilio && ubicacionValida) {
            empresasEnvio.filter(e => e.tipo === tipo).forEach(e => selector.add(new Option(e.nombre, e.id)));
            selector.value = seleccion;
            if (!selector.value) selector.selectedIndex = 0;
        }

        selector.disabled = !domicilio || !ubicacionValida;

        const descripcion = !domicilio ? 'Retiro gratuito en sucursal' : !ubicacionValida ? 'Pendiente de seleccionar ubicación' : mismaCiudad ? 'Entrega local' : 'Entrega nacional';

        $('tipo-envio-texto').textContent = descripcion;
        $('resumen-modalidad-envio').textContent = descripcion;
        $('importe-envio').textContent = monedaEnvio(costo);
        $('resumen-costo-envio').textContent = domicilio && !ubicacionValida ? 'Por calcular' : monedaEnvio(costo);
        $('isv-con-envio').textContent = monedaEnvio(Number(configEl.dataset.isvProductos));

        document.querySelectorAll('[data-total-con-envio]').forEach(el => el.textContent = monedaEnvio(total));

        const clave = JSON.stringify(datosEntrega());

        if (claveEnvioAnterior !== clave) {
            referenciaValidada = '';
            clearTimeout(temporizadorReferencia);
            peticionReferencia?.abort();
            $('transfer-reference').classList.remove('is-valid', 'is-invalid');
            $('transfer-message').classList.add('d-none');

            if (claveEnvioAnterior !== null && $('transfer-reference').value.trim()) {
                $('transfer-reference').dispatchEvent(new Event('input'));
            }
        }

        claveEnvioAnterior = clave;
    }

    ['department', 'city'].forEach(id => $(id).addEventListener('change', () => {
        $('direccion_id').value = '';
        actualizarEntrega();
    }));

    $('empresa-envio').addEventListener('change', actualizarEntrega);

    document.querySelectorAll('input[name="tipo_entrega"]').forEach(r => r.addEventListener('change', actualizarEntrega));

    $('btn-confirmar-ubicacion').addEventListener('click', actualizarEntrega);
    $('saved-addresses-list').addEventListener('click', actualizarEntrega);
    window.addEventListener('pageshow', actualizarEntrega);

    actualizarEntrega();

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
        $('next-btn').innerHTML = p === 3 ? 'Confirmar pago <i class="bi bi-check2-circle ms-2"></i>' : 'Continuar <i class="bi bi-arrow-right ms-2"></i>';
    }

    $('prev-btn').onclick = () => { if (pasoActual > 1) irPaso(pasoActual - 1); };
    $('next-btn').onclick = async () => {
        if (pasoActual === 1) {
            actualizarEntrega();
            if (!validarPaso1()) return;

            if (datosEntrega().tipo_entrega === 'DOMICILIO' && !$('empresa-envio').value) {
                marcarCampoInvalido($('empresa-envio'), 'Selecciona una empresa de entrega.');
                $('empresa-envio').scrollIntoView({behavior: 'smooth', block: 'center'});
                $('empresa-envio').focus();
                return;
            }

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
            empresa_envio_id: tipoEntrega === 'DOMICILIO' ? $('empresa-envio').value : null,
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
            tarjeta:          metodoPago === 'tarjeta' ? detectarTarjeta($('card-number').value)?.tipo : null,
            transferencia_referencia: metodoPago === 'transferencia' ? $('transfer-reference').value.trim() : null,
        };

        $('next-btn').disabled = true;
        $('next-btn').textContent = 'Procesando pedido...';
        try {
            const resp = await fetch(URL_PROCESAR, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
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
            $('next-btn').innerHTML = 'Confirmar pago <i class="bi bi-check2-circle ms-2"></i>';
        }
    };
});