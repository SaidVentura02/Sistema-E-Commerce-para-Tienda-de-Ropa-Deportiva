document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appCatalogo');
    const urlListado = app.dataset.listado;
    const urlBase = app.dataset.base;
    const singular = app.dataset.singular;
    const modo = app.dataset.modo;
    const singularMayuscula = singular.charAt(0).toUpperCase() + singular.slice(1);

    const form = document.getElementById('formCatalogo');
    const token = form.querySelector('input[name="_token"]').value;
    const inputNombre = document.getElementById('nombre');
    const inputDescripcion = document.getElementById('descripcion');
    const inputActiva = document.getElementById('activa');
    const errorNombre = document.getElementById('errorNombre');
    const errorDescripcion = document.getElementById('errorDescripcion');
    const tbody = document.getElementById('tablaCatalogo');
    const aviso = document.getElementById('avisoCatalogo');
    const titulo = document.getElementById('tituloModalCatalogo');
    const buscar = document.getElementById('buscar');
    const contador = document.getElementById('contador');

    const elementoModal = document.getElementById('modalCatalogo');
    const modal = new bootstrap.Modal(elementoModal);
    const modalEliminar = new bootstrap.Modal(document.getElementById('modalEliminar'));

    let registros = [];
    let idEliminar = null;
    let temporizador = null;

    const cabeceras = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token,
    };

    function mostrarAviso(texto, tipo = 'success') {
        const esError = tipo === 'danger';

        const icono = document.createElement('i');
        icono.className = 'bi ' + (esError ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill');

        const mensaje = document.createElement('span');
        mensaje.textContent = texto;

        aviso.className = 'cat-aviso ' + (esError ? 'cat-aviso-error' : 'cat-aviso-ok');
        aviso.replaceChildren(icono, mensaje);

        clearTimeout(temporizador);
        temporizador = setTimeout(() => aviso.classList.add('d-none'), 4000);
    }

    function limpiarErrores() {
        inputNombre.classList.remove('is-invalid');
        errorNombre.textContent = '';

        if (inputDescripcion) {
            inputDescripcion.classList.remove('is-invalid');
            errorDescripcion.textContent = '';
        }
    }

    function crearBoton(clase, icono, etiqueta, accion) {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'cat-btn-icono ' + clase;
        boton.title = etiqueta;
        boton.setAttribute('aria-label', etiqueta);

        const i = document.createElement('i');
        i.className = 'bi ' + icono;
        boton.appendChild(i);

        boton.addEventListener('click', accion);
        return boton;
    }

    function crearFila(registro) {
        const tr = document.createElement('tr');

        const tdNombre = document.createElement('td');
        const celda = document.createElement('div');
        celda.className = 'cat-celda-nombre';

        const avatar = document.createElement('span');
        avatar.className = 'cat-avatar cat-av-' + (registro.nombre.charCodeAt(0) % 6);
        avatar.textContent = registro.nombre.charAt(0).toUpperCase();

        const nombre = document.createElement('span');
        nombre.textContent = registro.nombre;

        celda.append(avatar, nombre);
        tdNombre.appendChild(celda);

        const tdExtra = document.createElement('td');
        if (modo === 'activa') {
            const pill = document.createElement('span');
            pill.className = 'cat-pill ' + (registro.activa ? 'cat-pill-activa' : 'cat-pill-inactiva');
            pill.textContent = registro.activa ? 'Activa' : 'Inactiva';
            tdExtra.appendChild(pill);
        } else {
            const texto = document.createElement('span');
            texto.className = 'cat-descripcion';
            texto.textContent = registro.descripcion ?? '—';
            tdExtra.appendChild(texto);
        }

        const tdAcciones = document.createElement('td');
        tdAcciones.className = 'text-end';
        const acciones = document.createElement('div');
        acciones.className = 'cat-acciones';
        acciones.append(
            crearBoton('editar', 'bi-pencil-square', 'Editar ' + registro.nombre, () => abrirEditar(registro)),
            crearBoton('borrar', 'bi-trash3', 'Eliminar ' + registro.nombre, () => abrirEliminar(registro))
        );
        tdAcciones.appendChild(acciones);

        tr.append(tdNombre, tdExtra, tdAcciones);
        return tr;
    }

    function pintar() {
        const texto = buscar.value.trim().toLowerCase();
        const visibles = registros.filter((registro) =>
            registro.nombre.toLowerCase().includes(texto) ||
            (registro.descripcion ?? '').toLowerCase().includes(texto)
        );

        tbody.replaceChildren();

        if (visibles.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 3;
            td.className = 'cat-sin-resultados';
            td.textContent = 'No se encontraron registros.';
            tr.appendChild(td);
            tbody.appendChild(tr);
        } else {
            visibles.forEach((registro) => tbody.appendChild(crearFila(registro)));
        }

        contador.textContent = visibles.length + (visibles.length === 1 ? ' registro' : ' registros');
    }

    async function cargar() {
        const respuesta = await fetch(urlListado, { headers: { 'Accept': 'application/json' } });
        registros = await respuesta.json();
        pintar();
    }

    function abrirNuevo() {
        form.reset();
        form.dataset.id = '';
        limpiarErrores();
        if (inputActiva) {
            inputActiva.checked = true;
        }
        titulo.textContent = 'Nueva ' + singular;
        modal.show();
    }

    function abrirEditar(registro) {
        limpiarErrores();
        form.dataset.id = registro.id;
        inputNombre.value = registro.nombre;
        if (inputActiva) {
            inputActiva.checked = registro.activa;
        } else {
            inputDescripcion.value = registro.descripcion ?? '';
        }
        titulo.textContent = 'Editar ' + singular;
        modal.show();
    }

    function abrirEliminar(registro) {
        idEliminar = registro.id;
        document.getElementById('nombreEliminar').textContent = registro.nombre;
        modalEliminar.show();
    }

    document.getElementById('btnNuevo').addEventListener('click', abrirNuevo);
    buscar.addEventListener('input', pintar);
    elementoModal.addEventListener('shown.bs.modal', () => inputNombre.focus());

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarErrores();

        const id = form.dataset.id;
        const url = id ? `${urlBase}/${id}` : urlBase;

        const cuerpo = { nombre: inputNombre.value.trim() };
        if (modo === 'activa') {
            cuerpo.activa = inputActiva.checked;
        } else {
            cuerpo.descripcion = inputDescripcion.value.trim() || null;
        }

        const respuesta = await fetch(url, {
            method: id ? 'PUT' : 'POST',
            headers: cabeceras,
            body: JSON.stringify(cuerpo),
        });
        const datos = await respuesta.json();

        if (respuesta.status === 422) {
            if (datos.errors.nombre) {
                inputNombre.classList.add('is-invalid');
                errorNombre.textContent = datos.errors.nombre[0];
            }
            if (inputDescripcion && datos.errors.descripcion) {
                inputDescripcion.classList.add('is-invalid');
                errorDescripcion.textContent = datos.errors.descripcion[0];
            }
            return;
        }

        if (!respuesta.ok) {
            modal.hide();
            mostrarAviso(datos.message || 'Ocurrió un error.', 'danger');
            return;
        }

        modal.hide();
        mostrarAviso(singularMayuscula + (id ? ' actualizada.' : ' creada.'));
        cargar();
    });

    document.getElementById('btnConfirmarEliminar').addEventListener('click', async () => {
        const respuesta = await fetch(`${urlBase}/${idEliminar}`, {
            method: 'DELETE',
            headers: cabeceras,
        });
        const datos = await respuesta.json();

        modalEliminar.hide();
        mostrarAviso(datos.message, respuesta.ok ? 'success' : 'danger');

        if (respuesta.ok) {
            cargar();
        }
    });

    cargar();
});