document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-sugerencias]').forEach(formulario => {
        const input = formulario.querySelector('input[name="q"]'), resultados = formulario.querySelector('[data-resultados-busqueda]');
        let temporizador, peticion, secuencia = 0;

        const cerrar = () => resultados.classList.add('d-none');

        function cancelar() {
            clearTimeout(temporizador);
            peticion?.abort();
            secuencia++;
        }

        function mostrarMensaje(mensaje) {
            resultados.replaceChildren();
            const texto = document.createElement('div');
            texto.className = 'p-3 small text-muted';
            texto.textContent = mensaje;
            resultados.append(texto);
            resultados.classList.remove('d-none');
        }

        function mostrarProductos(datos, busqueda) {
            resultados.replaceChildren();

            if (!datos.productos.length) {
                mostrarMensaje('No se encontraron productos en esta sucursal.');
                return;
            }

            datos.productos.forEach(producto => {
                const enlace = document.createElement('a'), nombre = document.createElement('div'), marca = document.createElement('small');

                enlace.href = producto.url;
                enlace.className = 'd-block p-2 border-bottom text-dark text-decoration-none';
                nombre.className = 'fw-semibold small';
                nombre.textContent = producto.nombre;
                marca.className = 'text-muted';
                marca.textContent = producto.marca;

                enlace.append(nombre, marca);
                resultados.append(enlace);
            });

            const todos = document.createElement('a'), url = new URL(formulario.action);
            url.searchParams.set('q', busqueda);
            todos.href = url.toString();
            todos.className = 'd-block p-3 text-center text-dark fw-bold small text-decoration-none';
            todos.textContent = `Ver todos los resultados (${datos.total})`;

            resultados.append(todos);
            resultados.classList.remove('d-none');
        }

        async function buscar(busqueda, solicitud) {
            peticion = new AbortController();

            try {
                const url = new URL(formulario.dataset.sugerencias);
                url.searchParams.set('q', busqueda);

                const respuesta = await fetch(url, {headers: {'Accept': 'application/json'}, signal: peticion.signal});
                if (!respuesta.ok) throw new Error('No se pudo realizar la búsqueda.');

                const datos = await respuesta.json();

                if (solicitud !== secuencia || input.value.trim() !== busqueda) return;
                mostrarProductos(datos, busqueda);
            } catch (error) {
                if (error.name !== 'AbortError' && solicitud === secuencia) mostrarMensaje('No se pudo consultar el catálogo.');
            }
        }

        input.addEventListener('input', () => {
            cancelar();
            const busqueda = input.value.trim();

            if (busqueda.length < 2) {
                cerrar();
                return;
            }

            const solicitud = secuencia;
            cerrar();
            temporizador = setTimeout(() => buscar(busqueda, solicitud), 350);
        });

        input.addEventListener('focus', () => {
            if (input.value.trim().length >= 2) input.dispatchEvent(new Event('input'));
        });

        input.addEventListener('keydown', evento => {
            if (evento.key === 'Escape') {
                cancelar();
                cerrar();
            }
        });

        formulario.addEventListener('submit', () => {
            cancelar();
            cerrar();
        });

        document.addEventListener('click', evento => {
            if (!formulario.contains(evento.target)) {
                cancelar();
                cerrar();
            }
        });
    });
});