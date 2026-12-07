document.addEventListener('DOMContentLoaded', function () {
    const configEl = document.getElementById('perfilConfig');
    if (!configEl) return;

    const API_REVERSE = configEl.dataset.apiReverse || '';
    const deptoSelect = document.getElementById('selectDepartamentoNueva');
    const muniSelect = document.getElementById('selectMunicipioNueva');
    const modalEl = document.getElementById('modalMapaPerfil');
    const inputDir = document.getElementById('perfil_direccion_detalle');
    const inputLat = document.getElementById('perfil_latitud');
    const inputLng = document.getElementById('perfil_longitud');
    const previewBox = document.getElementById('perfil-location-preview');
    const previewTitle = document.getElementById('perfil-location-title');
    const previewCoords = document.getElementById('perfil-location-coords');
    const modalDirTexto = document.getElementById('perfilModalDireccionTexto');
    const modalCoordsTexto = document.getElementById('perfilModalCoordsTexto');
    const btnConfirmar = document.getElementById('btnPerfilConfirmarUbicacion');
    const btnGps = document.getElementById('btnPerfilGps');

    let mapa = null;
    let marcador = null;
    let latSel = parseFloat(configEl.dataset.latInicial || '14.0723') || 14.0723;
    let lngSel = parseFloat(configEl.dataset.lngInicial || '-87.1921') || -87.1921;
    let dirDet = configEl.dataset.dirInicial || 'Tegucigalpa, Francisco Morazán, Honduras';
    let ciudadDet = configEl.dataset.ciudadInicial || 'Distrito Central';
    let deptoDet = configEl.dataset.deptoInicial || 'Francisco Morazán';
    let allMuniOptions = [];

    if (muniSelect) {
        allMuniOptions = Array.from(muniSelect.querySelectorAll('option[data-depto]'));
    }

    function poblarMunicipios(deptoId, seleccionadoNombre = '') {
        if (!muniSelect) return;
        muniSelect.innerHTML = '<option value="">Selecciona municipio...</option>';
        allMuniOptions.forEach(opt => {
            if (!deptoId || opt.getAttribute('data-depto') === String(deptoId)) {
                const clon = opt.cloneNode(true);
                if (seleccionadoNombre && clon.dataset.nombre && clon.dataset.nombre.toLowerCase() === seleccionadoNombre.toLowerCase()) {
                    clon.selected = true;
                }
                muniSelect.appendChild(clon);
            }
        });
    }

    async function geocodificar(lat, lng) {
        latSel = Number(Number(lat).toFixed(6));
        lngSel = Number(Number(lng).toFixed(6));
        modalCoordsTexto.textContent = `Lat: ${latSel}, Lng: ${lngSel}`;
        modalDirTexto.textContent = 'Buscando dirección...';
        try {
            const res = await fetch(`${API_REVERSE}?lat=${latSel}&lng=${lngSel}`, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            if (json.ok && json.data) {
                ({ direccion: dirDet, ciudad: ciudadDet, departamento: deptoDet } = json.data);
            }
        } catch (_) {
            dirDet = `Coordenadas (${latSel}, ${lngSel})`;
        }
        modalDirTexto.textContent = dirDet;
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
                modalCoordsTexto.textContent = `Lat: ${latSel}, Lng: ${lngSel}`;
                previewCoords.textContent = `Zona seleccionada: ${consulta} (${latSel}, ${lngSel})`;
                if (mapa && marcador) {
                    mapa.setView([latSel, lngSel], municipio ? 14 : 11);
                    marcador.setLatLng([latSel, lngSel]);
                    geocodificar(latSel, lngSel);
                }
            }
        } catch (_) {}
    }

    if (deptoSelect) {
        deptoSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const deptoId = this.value;
            const nombreDepto = opt?.dataset?.nombre || '';
            poblarMunicipios(deptoId);
            centrarMapaEnZona('', nombreDepto);
        });
    }

    if (muniSelect) {
        muniSelect.addEventListener('change', function () {
            const optMuni = this.options[this.selectedIndex];
            const nombreMuni = optMuni?.dataset?.nombre || '';
            const optDepto = deptoSelect?.options[deptoSelect.selectedIndex];
            const nombreDepto = optDepto?.dataset?.nombre || '';
            centrarMapaEnZona(nombreMuni, nombreDepto);
        });
    }

    function inicializarMapa() {
        if (typeof L === 'undefined') return;
        if (inputLat.value && inputLng.value) {
            latSel = parseFloat(inputLat.value);
            lngSel = parseFloat(inputLng.value);
        }

        if (!mapa) {
            mapa = L.map('mapaPerfilEntrega').setView([latSel, lngSel], 14);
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

    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', inicializarMapa);
    }

    if (btnGps) {
        btnGps.addEventListener('click', function () {
            navigator.geolocation?.getCurrentPosition(
                pos => {
                    if (mapa && marcador) {
                        mapa.setView([pos.coords.latitude, pos.coords.longitude], 16);
                        marcador.setLatLng([pos.coords.latitude, pos.coords.longitude]);
                    }
                    geocodificar(pos.coords.latitude, pos.coords.longitude);
                },
                () => alert('No se pudo obtener tu ubicación GPS.')
            );
        });
    }

    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', function () {
            inputLat.value = latSel;
            inputLng.value = lngSel;
            inputDir.value = dirDet;

            if (deptoSelect && deptoDet) {
                for (const opt of deptoSelect.options) {
                    const nDepto = opt.dataset?.nombre || '';
                    if (nDepto && deptoDet.toLowerCase().includes(nDepto.toLowerCase())) {
                        deptoSelect.value = opt.value;
                        poblarMunicipios(opt.value, ciudadDet);
                        break;
                    }
                }
            }

            previewBox.classList.add('selected');
            previewTitle.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> ${dirDet}`;
            previewCoords.textContent = `Coordenadas registradas: ${latSel}, ${lngSel}`;
        });
    }

    const formDir = document.getElementById('formNuevaDireccionPerfil');
    if (formDir) {
        formDir.addEventListener('submit', function (e) {
            if (!inputLat.value || !inputLng.value || !inputDir.value) {
                e.preventDefault();
                alert('Por favor abre el mapa y confirma tu ubicación exacta antes de guardar la dirección.');
            }
        });
    }
});