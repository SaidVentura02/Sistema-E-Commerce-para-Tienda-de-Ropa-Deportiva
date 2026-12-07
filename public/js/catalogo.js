document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appCatalogo');
    const urlListado = app.dataset.url;
    const form = document.getElementById('formFiltros');
    const grid = document.getElementById('gridProductos');
    const contador = document.getElementById('contadorProductos');
    const paginacion = document.getElementById('paginacion');
    const sinResultados = document.getElementById('sinResultados');
    const errorCatalogo = document.getElementById('errorCatalogo');
    const btnLimpiar = document.getElementById('btnLimpiar');

    const camposUrl = ['q', 'marca', 'categoria', 'disciplina', 'genero', 'talla_id', 'precio_min', 'precio_max', 'orden'];
    let temporizador = null;
    let peticionActual = null;

    const inicial = new URLSearchParams(window.location.search);
    camposUrl.forEach((nombre) => {
        if (inicial.get(nombre) !== null) {
            form.elements[nombre].value = inicial.get(nombre);
        }
    });
    form.elements.ofertas.checked = inicial.get('ofertas') === '1';
    const paginaInicial = parseInt(inicial.get('page'), 10) || 1;

    function construirParametros(numeroPagina) {
        const parametros = new URLSearchParams();

        new FormData(form).forEach((valor, clave) => {
            const limpio = String(valor).trim();
            if (limpio !== '' && !(clave === 'orden' && limpio === 'recientes')) {
                parametros.set(clave, limpio);
            }
        });

        if (numeroPagina > 1) {
            parametros.set('page', numeroPagina);
        }

        return parametros.toString();
    }

    function mostrarError(texto) {
        errorCatalogo.textContent = texto;
        errorCatalogo.classList.remove('d-none');
    }

    function crearTarjeta(producto) {
        const columna = document.createElement('div');
        columna.className = 'col';

        const tarjeta = document.createElement('div');
        tarjeta.className = 'card h-100 position-relative shadow-sm';

        if (producto.precio_oferta) {
            const insignia = document.createElement('div');
            insignia.className = 'badge bg-danger text-white position-absolute';
            insignia.style.top = '0.5rem';
            insignia.style.right = '0.5rem';
            insignia.style.zIndex = '10';
            insignia.textContent = 'Oferta';
            tarjeta.appendChild(insignia);
        }

        const marco = document.createElement('div');
        marco.className = 'ratio ratio-4x3 bg-secondary bg-opacity-10';
        const imagen = document.createElement('img');
        imagen.loading = 'lazy';
        imagen.decoding = 'async';
        imagen.src = producto.imagen;
        imagen.alt = producto.tiene_imagen ? producto.nombre : 'Imagen no disponible';
        imagen.style.objectFit = producto.tiene_imagen ? 'cover' : 'contain';
        marco.appendChild(imagen);

        const cuerpo = document.createElement('div');
        cuerpo.className = 'card-body text-center';

        const marca = document.createElement('p');
        marca.className = 'text-muted small mb-1';
        marca.textContent = producto.marca;

        const nombre = document.createElement('h6');
        nombre.className = 'fw-bolder';
        nombre.textContent = producto.nombre;

        const precio = document.createElement('div');
        if (producto.precio_oferta) {
            const anterior = document.createElement('span');
            anterior.className = 'text-muted text-decoration-line-through me-2';
            anterior.textContent = 'L ' + producto.precio;
            const actual = document.createElement('span');
            actual.className = 'fw-bold text-danger';
            actual.textContent = 'L ' + producto.precio_oferta;
            precio.append(anterior, actual);
        } else {
            precio.textContent = 'L ' + producto.precio;
        }

        cuerpo.append(marca, nombre, precio);

        const pie = document.createElement('div');
        pie.className = 'card-footer p-3 pt-0 border-top-0 bg-transparent text-center';
        const enlace = document.createElement('a');
        enlace.className = 'btn btn-outline-dark';
        enlace.href = producto.url;
        enlace.textContent = 'Ver producto';
        pie.appendChild(enlace);

        tarjeta.append(marco, cuerpo, pie);
        columna.appendChild(tarjeta);
        return columna;
    }

    function crearItemPagina(texto, destino, deshabilitado, activo) {
        const item = document.createElement('li');
        item.className = 'page-item' + (deshabilitado ? ' disabled' : '') + (activo ? ' active' : '');

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'page-link';
        boton.textContent = texto;

        if (!deshabilitado) {
            boton.addEventListener('click', () => {
                cargar(destino);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        item.appendChild(boton);
        return item;
    }

    function pintarPaginacion(actual, ultima) {
        paginacion.replaceChildren();

        if (ultima <= 1) {
            return;
        }

        paginacion.appendChild(crearItemPagina('Anterior', actual - 1, actual === 1, false));
        for (let numero = 1; numero <= ultima; numero++) {
            paginacion.appendChild(crearItemPagina(String(numero), numero, false, numero === actual));
        }
        paginacion.appendChild(crearItemPagina('Siguiente', actual + 1, actual === ultima, false));
    }

    function pintar(datos) {
        grid.replaceChildren(...datos.productos.map(crearTarjeta));
        contador.textContent = datos.total + (datos.total === 1 ? ' producto' : ' productos');
        sinResultados.classList.toggle('d-none', datos.total > 0);
        pintarPaginacion(datos.pagina, datos.ultima);
    }

    async function cargar(numeroPagina = 1) {
        clearTimeout(temporizador);
        peticionActual?.abort();
        const peticion = new AbortController();
        peticionActual = peticion;
        const consulta = construirParametros(numeroPagina);
        const direccion = consulta ? `${window.location.pathname}?${consulta}` : window.location.pathname;
        window.history.replaceState(null, '', direccion);

        errorCatalogo.classList.add('d-none');
        grid.classList.add('opacity-50');

        try {
            const respuesta = await fetch(`${urlListado}?${consulta}`, {
                headers: { 'Accept': 'application/json' },
                signal: peticion.signal,
            });

            if (peticionActual !== peticion) return;
            if (respuesta.status === 422) {
                mostrarError('Revisa los valores de los filtros.');
                return;
            }

            if (!respuesta.ok) {
                throw new Error('Respuesta no valida');
            }

            const datos = await respuesta.json();
            if (peticionActual === peticion) pintar(datos);
        } catch (error) {
            if (error.name !== 'AbortError' && peticionActual === peticion) {
                mostrarError('No se pudo cargar el catálogo. Intenta de nuevo.');
            }
        } finally {
            if (peticionActual === peticion) grid.classList.remove('opacity-50');
        }
    }

    function programarCarga() {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => cargar(1), 400);
    }

    ['q', 'precio_min', 'precio_max', 'talla_id'].forEach((nombre) => {
        form.elements[nombre].addEventListener('input', programarCarga);
    });

    ['marca', 'categoria', 'disciplina', 'genero', 'talla_id', 'orden', 'ofertas'].forEach((nombre) => {
        form.elements[nombre].addEventListener('change', () => cargar(1));
    });

    form.addEventListener('submit', (evento) => {
        evento.preventDefault();
        cargar(1);
    });

    btnLimpiar.addEventListener('click', () => {
        form.reset();
        cargar(1);
    });

    cargar(paginaInicial);
});