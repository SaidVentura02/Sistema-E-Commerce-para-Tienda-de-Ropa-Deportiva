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
    const inputTipo = document.getElementById('tipo');
    const inputOrden = document.getElementById('orden');
    const inputStockMinimo = document.getElementById('stock_minimo');
    const errorTipo = document.getElementById('errorTipo');
    const errorOrden = document.getElementById('errorOrden');
    const errorStockMinimo = document.getElementById('errorStockMinimo');
    const inputCodigoHex = document.getElementById('codigo_hex');
    const selectorColor = document.getElementById('selectorColor');
    const errorCodigoHex = document.getElementById('errorCodigoHex');
    //al seleccionar color lo que hace es mandar el hex al texto
    if (selectorColor && inputCodigoHex) {
        selectorColor.addEventListener('input', () => {
            inputCodigoHex.value = selectorColor.value.toUpperCase();
        });
        inputCodigoHex.addEventListener('input', () => {
            const codigo = inputCodigoHex.value.trim();
            if (/^#[0-9A-Fa-f]{6}$/.test(codigo)) {
                selectorColor.value = codigo;
            }
        });
    }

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

    //adaptado para tallas
    function limpiarErrores() {
        const campos = [
            [inputNombre, errorNombre],
            [inputDescripcion, errorDescripcion],
            [inputTipo, errorTipo],
            [inputOrden, errorOrden],
            [inputStockMinimo, errorStockMinimo],
            [inputCodigoHex, errorCodigoHex]
        ];

        campos.forEach(([input, error]) => {
            if (input && error) {
                input.classList.remove('is-invalid');
                error.textContent = '';
                error.classList.remove('d-block');
            }
        });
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

        //recuadro para mostrar el color
        if (modo === 'colores' && /^#[0-9A-Fa-f]{6}$/.test(registro.codigo_hex ?? '')) {
            avatar.textContent = '';
            avatar.style.backgroundColor = registro.codigo_hex;
            avatar.style.border = '1px solid #d4d4d4';
        }

        const nombre = document.createElement('span');
        nombre.textContent = registro.nombre;

        celda.append(avatar, nombre);
        tdNombre.appendChild(celda);

        //adaptado a tallas y colores
        const tdExtra = document.createElement('td');
        if (modo === 'colores') {
            const codigo = document.createElement('span');
            codigo.className = 'cat-descripcion';
            codigo.textContent = registro.codigo_hex ?? 'Sin código';
            tdExtra.appendChild(codigo);
        } else if (modo === 'activa') {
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

        if (modo === 'tallas') {

            const tdTipo = document.createElement('td');
            const tdOrden = document.createElement('td');
            const tdStock = document.createElement('td');
            tdTipo.textContent = registro.tipo;
            tdOrden.textContent = registro.orden;
            tdStock.textContent = registro.stock_minimo;
            tr.append(
                tdNombre,
                tdTipo,
                tdOrden,
                tdStock,
                tdAcciones
            );
        } else {
            tr.append(tdNombre, tdExtra, tdAcciones);
        }
        return tr;
    }

    function pintar() {
        const texto = buscar.value.trim().toLowerCase();
        const visibles = registros.filter((registro) =>
            registro.nombre.toLowerCase().includes(texto) ||
            (registro.descripcion ?? '').toLowerCase().includes(texto)||
            (registro.tipo ?? '').toLowerCase().includes(texto)||
            (registro.codigo_hex ?? '').toLowerCase().includes(texto)
        );

        tbody.replaceChildren();

        if (visibles.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = modo === 'tallas' ? 5 : 3;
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
        titulo.textContent = (modo === 'colores' ? 'Nuevo ' : 'Nueva ') + singular;
        modal.show();
    }

    //adaptada para tallas y colores
    function abrirEditar(registro) {
        limpiarErrores();
        form.dataset.id = registro.id;
        inputNombre.value = registro.nombre;
        if (modo === 'tallas') {
            inputTipo.value = registro.tipo;
            inputOrden.value = registro.orden;
            inputStockMinimo.value = registro.stock_minimo;
        } else if (modo === 'colores') {
            inputCodigoHex.value = registro.codigo_hex ?? '';
            selectorColor.value = /^#[0-9A-Fa-f]{6}$/.test(registro.codigo_hex ?? '') ? registro.codigo_hex: '#000000';
        } else if (inputActiva) {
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
            if (modo === 'tallas') {
                cuerpo.tipo = inputTipo.value;
                cuerpo.orden = inputOrden.value;
                cuerpo.stock_minimo = inputStockMinimo.value;
            } else if (modo === 'colores') {
                cuerpo.codigo_hex = inputCodigoHex.value.trim().toUpperCase() || null;
            } else if (modo === 'activa') {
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
            const campos = {
                nombre: [inputNombre, errorNombre],
                descripcion: [inputDescripcion, errorDescripcion],
                tipo: [inputTipo, errorTipo],
                orden: [inputOrden, errorOrden],
                stock_minimo: [inputStockMinimo, errorStockMinimo],
                codigo_hex: [inputCodigoHex, errorCodigoHex]
            };
            Object.entries(datos.errors ?? {}).forEach(([campo, mensajes]) => {
                const elementos = campos[campo];
                if (elementos) {
                    const [input, error] = elementos;
                    if (input && error) {
                        input.classList.add('is-invalid');
                        error.textContent = mensajes[0];
                        error.classList.add('d-block');
                    }
                }
            });
            return;
        }

        if (!respuesta.ok) {
            modal.hide();
            mostrarAviso(datos.message || 'Ocurrió un error.', 'danger');
            return;
        }
        modal.hide();
        const mensaje = modo === 'colores' ? (id ? ' actualizado.' : ' creado.') : (id ? ' actualizada.' : ' creada.');
        mostrarAviso(singularMayuscula + mensaje);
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