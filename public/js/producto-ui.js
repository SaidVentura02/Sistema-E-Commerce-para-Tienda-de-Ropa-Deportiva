document.addEventListener('DOMContentLoaded', () => {
    // Selección de fotografías y ampliación sin descargar el modelo 3D.
    const galeria = document.getElementById('galeria-producto');
    const fotoActual = document.getElementById('foto-producto');
    const modalZoom = document.getElementById('modalZoom');
    const fotoZoom = document.getElementById('foto-zoom');
    const nivelZoom = document.getElementById('nivel-zoom');
    const porcentajeZoom = document.getElementById('porcentaje-zoom');
    const contenedorZoom = document.getElementById('contenedor-zoom');
    const restablecerZoom = document.getElementById('restablecer-zoom');

    if (galeria && fotoActual) {
        const botones = galeria.querySelectorAll('[data-foto-url]');
        botones.forEach(boton => {
            boton.addEventListener('click', () => {
                fotoActual.src = boton.dataset.fotoUrl;
                botones.forEach(elemento => {
                    const seleccionado = elemento === boton;
                    elemento.classList.toggle('border-dark', seleccionado);
                    elemento.setAttribute('aria-pressed', String(seleccionado));
                });
            });
        });
    }

    if (modalZoom && fotoActual && fotoZoom && nivelZoom && porcentajeZoom && contenedorZoom) {
        function aplicarZoom() {
            const porcentaje = nivelZoom.value + '%';
            fotoZoom.style.width = porcentaje;
            porcentajeZoom.textContent = porcentaje;
        }

        function reiniciarZoom() {
            nivelZoom.value = 100;
            aplicarZoom();
            contenedorZoom.scrollTop = 0;
            contenedorZoom.scrollLeft = 0;
        }

        modalZoom.addEventListener('show.bs.modal', () => {
            fotoZoom.src = fotoActual.getAttribute('src');
            reiniciarZoom();
        });
        nivelZoom.addEventListener('input', aplicarZoom);
        restablecerZoom?.addEventListener('click', reiniciarZoom);
        modalZoom.addEventListener('hidden.bs.modal', () => fotoZoom.removeAttribute('src'));
    }

    // Alternador de vista 2D / 3D si existe el visor en la página
    const btnToggle = document.getElementById('btn-toggle-3d');
    const textoBtn = document.getElementById('texto-toggle-3d');
    const vista2d = document.getElementById('vista-2d');
    const vista3d = document.getElementById('vista-3d');

    if (btnToggle && vista2d && vista3d) {
        const visor = vista3d.querySelector('model-viewer');
        const estado = document.getElementById('estado-visor-3d');
        let mostrando3D = false;
        let cargandoBiblioteca = false;
        let modeloListo = false;

        function informar(mensaje) {
            if (!estado) return;
            estado.textContent = mensaje;
            estado.classList.toggle('d-none', !mensaje);
        }

        function cambiarVista(mostrar) {
            mostrando3D = mostrar;
            vista2d.classList.toggle('d-flex', !mostrar);
            vista2d.classList.toggle('d-none', mostrar);
            vista3d.classList.toggle('d-none', !mostrar);
            if (galeria) {
                galeria.classList.toggle('d-none', mostrar);
                galeria.classList.toggle('d-flex', !mostrar);
            }
            if (textoBtn) textoBtn.textContent = mostrar ? 'Ver foto' : 'Ver en 3D';
            const icon = btnToggle.querySelector('i');
            if (icon) icon.className = mostrar ? 'bi bi-image' : 'bi bi-box';
            visor?.toggleAttribute('auto-rotate', mostrar);
        }

        if (visor) {
            visor.addEventListener('load', () => {
                modeloListo = true;
                informar('');
            });
            visor.addEventListener('error', () => {
                modeloListo = false;
                visor.removeAttribute('src');
                informar('No se pudo cargar el modelo. Vuelve a la foto para reintentar.');
            });

            btnToggle.addEventListener('click', async () => {
                if (cargandoBiblioteca) return;
                if (mostrando3D) {
                    cambiarVista(false);
                    return;
                }
                cambiarVista(true);
                if (modeloListo) return;
                informar('Cargando visor 3D...');
                cargandoBiblioteca = true;
                try {
                    if (!customElements.get('model-viewer')) {
                        await import('https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js');
                        await customElements.whenDefined('model-viewer');
                    }
                    if (!visor.hasAttribute('src')) {
                        visor.setAttribute('src', visor.dataset.src);
                    }
                    if (!modeloListo) informar('Cargando modelo 3D...');
                } catch (error) {
                    informar('No se pudo cargar el visor 3D. Vuelve a la foto para reintentar.');
                } finally {
                    cargandoBiblioteca = false;
                }
            });
        }
    }

    // Envío de variante y cantidad al carrito
    const btnAgregar = document.getElementById('agregarcarrito');
    const alerta = document.getElementById('alerta-carrito');
    const inputVariante = document.getElementById('varianteid');
    const inputCantidad = document.getElementById('cantidad');

    if (!btnAgregar) return;

    const urlAgregar = btnAgregar.dataset.urlAgregar || '/carrito/agregar';
    const urlLogin = btnAgregar.dataset.urlLogin || '/login';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || btnAgregar.dataset.csrf
        || '';

    setInterval(() => {
        const tieneVariante = inputVariante && inputVariante.value !== '';
        const tieneCantidad = inputCantidad && parseInt(inputCantidad.value || '0', 10) > 0;
        if (tieneVariante && tieneCantidad && !btnAgregar.dataset.enviando) {
            btnAgregar.disabled = false;
        } else if (!tieneVariante || !tieneCantidad) {
            btnAgregar.disabled = true;
        }
    }, 200);

    btnAgregar.addEventListener('click', async () => {
        const varianteId = inputVariante?.value || '';
        const cantidad = parseInt(inputCantidad?.value || '0', 10);

        if (!varianteId || cantidad <= 0) {
            if (alerta) {
                alerta.className = 'alert alert-warning rounded-0';
                alerta.textContent = 'Selecciona una talla, un color y una cantidad válida.';
            }
            return;
        }

        btnAgregar.dataset.enviando = '1';
        btnAgregar.disabled = true;

        try {
            const resp = await fetch(urlAgregar, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ variante_id: varianteId, cantidad: cantidad })
            });

            const data = await resp.json();

            if (resp.status === 401 || data.requires_auth) {
                window.location.href = data.redirect || urlLogin;
                return;
            }

            if (!resp.ok || !data.ok) {
                if (alerta) {
                    alerta.className = 'alert alert-danger rounded-0';
                    alerta.textContent = data.mensaje || 'No se pudo agregar al carrito.';
                }
                return;
            }

            if (alerta) {
                alerta.className = 'alert alert-dark rounded-0';
                alerta.textContent = `${data.mensaje} (${data.resumen.unidades} artículo(s) en tu carrito)`;
            }

            if (typeof window.sincronizarCarritoUI === 'function') {
                window.sincronizarCarritoUI(data.carrito, data.resumen);
            }
        } catch (_) {
            if (alerta) {
                alerta.className = 'alert alert-danger rounded-0';
                alerta.textContent = 'Error de conexión al agregar el producto.';
            }
        } finally {
            delete btnAgregar.dataset.enviando;
            btnAgregar.disabled = false;
        }
    });
});
