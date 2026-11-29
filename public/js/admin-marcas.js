document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appMarcas');
    const urlListado = app.dataset.listado;
    const urlBase = app.dataset.base;

    const form = document.getElementById('formMarca');
    const token = form.querySelector('input[name="_token"]').value;
    const inputNombre = document.getElementById('nombre');
    const inputActiva = document.getElementById('activa');
    const errorNombre = document.getElementById('errorNombre');
    const tbody = document.getElementById('tablaMarcas');
    const aviso = document.getElementById('avisoMarcas');

    const modal = new bootstrap.Modal(document.getElementById('modalMarca'));
    const modalEliminar = new bootstrap.Modal(document.getElementById('modalEliminar'));
    let idEliminar = null;

    const cabeceras = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token,
    };

    function mostrarAviso(texto, tipo = 'success') {
        aviso.className = 'alert alert-' + tipo;
        aviso.textContent = texto;
    }

    function limpiarErrores() {
        inputNombre.classList.remove('is-invalid');
        errorNombre.textContent = '';
    }

    function crearFila(marca) {
        const tr = document.createElement('tr');

        const tdNombre = document.createElement('td');
        tdNombre.textContent = marca.nombre;

        const tdEstado = document.createElement('td');
        const badge = document.createElement('span');
        badge.className = 'badge ' + (marca.activa ? 'text-bg-success' : 'text-bg-secondary');
        badge.textContent = marca.activa ? 'Activa' : 'Inactiva';
        tdEstado.appendChild(badge);

        const tdAcciones = document.createElement('td');
        tdAcciones.className = 'text-end';

        const btnEditar = document.createElement('button');
        btnEditar.type = 'button';
        btnEditar.className = 'btn btn-sm btn-outline-dark me-2';
        btnEditar.textContent = 'Editar';
        btnEditar.addEventListener('click', () => abrirEditar(marca));

        const btnBorrar = document.createElement('button');
        btnBorrar.type = 'button';
        btnBorrar.className = 'btn btn-sm btn-outline-danger';
        btnBorrar.textContent = 'Eliminar';
        btnBorrar.addEventListener('click', () => abrirEliminar(marca));

        tdAcciones.append(btnEditar, btnBorrar);
        tr.append(tdNombre, tdEstado, tdAcciones);
        return tr;
    }

    async function cargar() {
        const respuesta = await fetch(urlListado, { headers: { 'Accept': 'application/json' } });
        const marcas = await respuesta.json();

        tbody.replaceChildren();
        marcas.forEach((marca) => tbody.appendChild(crearFila(marca)));
    }

    function abrirNuevo() {
        form.reset();
        form.dataset.id = '';
        limpiarErrores();
        inputActiva.checked = true;
        document.getElementById('tituloModalMarca').textContent = 'Nueva marca';
        modal.show();
    }

    function abrirEditar(marca) {
        limpiarErrores();
        form.dataset.id = marca.id;
        inputNombre.value = marca.nombre;
        inputActiva.checked = marca.activa;
        document.getElementById('tituloModalMarca').textContent = 'Editar marca';
        modal.show();
    }

    function abrirEliminar(marca) {
        idEliminar = marca.id;
        document.getElementById('nombreEliminar').textContent = marca.nombre;
        modalEliminar.show();
    }

    document.getElementById('btnNuevaMarca').addEventListener('click', abrirNuevo);

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarErrores();

        const id = form.dataset.id;
        const url = id ? `${urlBase}/${id}` : urlBase;

        const respuesta = await fetch(url, {
            method: id ? 'PUT' : 'POST',
            headers: cabeceras,
            body: JSON.stringify({
                nombre: inputNombre.value.trim(),
                activa: inputActiva.checked,
            }),
        });
        const datos = await respuesta.json();

        if (respuesta.status === 422) {
            inputNombre.classList.add('is-invalid');
            errorNombre.textContent = datos.errors.nombre ? datos.errors.nombre[0] : datos.message;
            return;
        }

        if (!respuesta.ok) {
            modal.hide();
            mostrarAviso(datos.message || 'Ocurrió un error.', 'danger');
            return;
        }

        modal.hide();
        mostrarAviso(id ? 'Marca actualizada.' : 'Marca creada.');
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