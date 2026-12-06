document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appProveedores');
    if (!app) return;

    const $ = id => document.getElementById(id);
    const base = app.dataset.base;
    const csrf = document.querySelector('#formProveedor input[name="_token"]').value;
    const modalProveedor = new bootstrap.Modal($('modalProveedor'));
    const modalDetalle = new bootstrap.Modal($('modalDetalleProveedor'));
    const modalEstado = new bootstrap.Modal($('modalEstadoProveedor'));
    const modalMarcas = new bootstrap.Modal($('modalMarcasProveedor'));
    const modalProductos = new bootstrap.Modal($('modalProductosProveedor'));
    const modalComparar = new bootstrap.Modal($('modalCompararCostos'));

    let proveedores = [], departamentos = [], productos = [], disponibles = [];
    let proveedorId = null, proveedorComercial = null, cambioEstado = null;
    let solicitudMunicipios = 0, temporizadorAviso;

    const moneda = valor => valor === null || valor === undefined ? 'Sin registrar' : 'L ' + Number(valor).toLocaleString('es-HN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const normalizar = valor => String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const escapar = valor => String(valor ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]));
    const estado = activo => `<span class="cat-pill ${activo ? 'cat-pill-activa' : 'cat-pill-inactiva'}">${activo ? 'Activo' : 'Inactivo'}</span>`;
    const boton = (accion, id, icono, titulo, clase = '') => `<button type="button" class="cat-btn-icono ${clase}" data-accion="${accion}" data-id="${id}" title="${titulo}" aria-label="${titulo}"><i class="bi ${icono}"></i></button>`;
    const filaVacia = (columnas, mensaje) => `<tr><td colspan="${columnas}" class="text-center text-muted py-4">${escapar(mensaje)}</td></tr>`;

    async function peticion(url, metodo = 'GET', datos = null) {
        const opciones = {method: metodo, headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}};
        if (datos !== null) opciones.body = JSON.stringify(datos);

        const respuesta = await fetch(url, opciones);
        const resultado = await respuesta.json().catch(() => ({}));

        if (!respuesta.ok) {
            const mensaje = Object.values(resultado.errors || {}).flat()[0] || resultado.message || 'No se pudo completar la operación.';
            const error = new Error(mensaje);
            error.errores = resultado.errors || {};
            throw error;
        }
        return resultado;
    }

    function aviso(mensaje, correcto = true) {
        clearTimeout(temporizadorAviso);
        $('avisoProveedores').className = `cat-aviso ${correcto ? 'cat-aviso-ok' : 'cat-aviso-error'}`;
        $('avisoProveedores').textContent = mensaje;
        temporizadorAviso = setTimeout(() => $('avisoProveedores').classList.add('d-none'), 4500);
    }

    function errorModal(id, mensaje = '') {
        $(id).textContent = mensaje;
        $(id).classList.toggle('d-none', !mensaje);
    }

    async function ejecutar(botonActual, accion, mostrarError) {
        if (botonActual.disabled) return;
        botonActual.disabled = true;
        try {
            await accion();
        } catch (error) {
            mostrarError(error);
        } finally {
            botonActual.disabled = false;
        }
    }

    function opcionesSelect(id, lista, mensaje, seleccionado = '') {
        $(id).innerHTML = `<option value="">${mensaje}</option>`;
        lista.forEach(item => $(id).add(new Option(item.nombre, item.id)));
        $(id).value = seleccionado;
    }

    // LISTADO PRINCIPAL
    async function cargarProveedores() {
        proveedores = await peticion(app.dataset.listado);
        renderizarProveedores();
    }

    function renderizarProveedores() {
        const busqueda = normalizar($('buscarProveedor').value);
        const filtro = $('filtroEstado').value;
        const activos = proveedores.filter(p => p.activo).length;

        $('totalProveedores').textContent = proveedores.length;
        $('totalActivos').textContent = activos;
        $('totalInactivos').textContent = proveedores.length - activos;

        const filtrados = proveedores.filter(p => {
            const texto = normalizar([p.nombre, p.rtn, p.telefono, p.correo, p.municipio?.nombre, p.municipio?.departamento?.nombre].join(' '));
            return texto.includes(busqueda) && (filtro === 'todos' || (filtro === 'activos' ? p.activo : !p.activo));
        });

        $('contadorProveedores').textContent = `${filtrados.length} registros`;
        $('tablaProveedores').innerHTML = filtrados.map(p => `
            <tr>
                <td>
                    <div class="cat-celda-nombre">
                        <span class="cat-avatar cat-av-${Number(p.id) % 6}"><i class="bi bi-truck"></i></span>
                        <div><strong>${escapar(p.nombre)}</strong><div class="cat-descripcion">${escapar(p.correo || 'Sin correo')}</div></div>
                    </div>
                </td>
                <td>${escapar(p.rtn)}</td>
                <td>${escapar(p.municipio?.nombre || 'Sin municipio')}<div class="cat-descripcion">${escapar(p.municipio?.departamento?.nombre || '')}</div></td>
                <td>${escapar(p.telefono || 'No registrado')}</td>
                <td>${p.marcas_count}</td>
                <td>${p.productos_count}</td>
                <td>${estado(p.activo)}</td>
                <td>
                    <div class="cat-acciones justify-content-end flex-wrap">
                        ${boton('detalle', p.id, 'bi-eye', 'Ver detalles')}
                        ${boton('editar', p.id, 'bi-pencil-square', 'Editar proveedor', 'editar')}
                        ${boton('marcas', p.id, 'bi-tags', 'Administrar marcas')}
                        ${boton('productos', p.id, 'bi-box-seam', 'Administrar productos')}
                        ${boton('estado', p.id, 'bi-power', p.activo ? 'Desactivar proveedor' : 'Activar proveedor', p.activo ? 'borrar' : '')}
                    </div>
                </td>
            </tr>`).join('') || filaVacia(8, 'No se encontraron proveedores.');
    }

    // REGISTRO Y EDICIÓN
    function limpiarFormulario() {
        $('formProveedor').reset();
        $('formProveedor').querySelectorAll('.is-invalid').forEach(campo => campo.classList.remove('is-invalid'));
        $('formProveedor').querySelectorAll('.invalid-feedback').forEach(campo => campo.textContent = '');
        errorModal('errorFormularioProveedor');
        proveedorId = null;
    }

    async function cargarDepartamentos(seleccionado = '') {
        if (!departamentos.length) departamentos = await peticion(app.dataset.departamentos);
        opcionesSelect('departamento_id', departamentos, 'Seleccione un departamento', seleccionado);
    }

    async function cargarMunicipios(departamentoId, seleccionado = '') {
        const solicitud = ++solicitudMunicipios;
        $('municipio_id').disabled = true;
        opcionesSelect('municipio_id', [], departamentoId ? 'Cargando municipios...' : 'Seleccione un departamento primero');
        if (!departamentoId) return;

        const municipios = await peticion(`${app.dataset.departamentos}/${departamentoId}/municipios`);
        if (solicitud !== solicitudMunicipios) return;

        opcionesSelect('municipio_id', municipios, 'Seleccione un municipio', seleccionado);
        $('municipio_id').disabled = false;
    }

    async function abrirFormulario(id = null) {
        limpiarFormulario();
        proveedorId = id;
        $('tituloModalProveedor').textContent = id ? 'Editar proveedor' : 'Nuevo proveedor';

        if (id) {
            const proveedor = await peticion(`${base}/${id}`);
            ['nombre', 'rtn', 'telefono', 'correo', 'direccion'].forEach(campo => $(campo).value = proveedor[campo] ?? '');
            await cargarDepartamentos(proveedor.municipio?.departamento_id || '');
            await cargarMunicipios(proveedor.municipio?.departamento_id, proveedor.municipio_id);
        } else {
            await cargarDepartamentos();
            await cargarMunicipios('');
        }
        modalProveedor.show();
    }

    function mostrarErroresFormulario(error) {
        errorModal('errorFormularioProveedor', error.message);
        Object.entries(error.errores || {}).forEach(([campo, mensajes]) => {
            if ($(campo)) $(campo).classList.add('is-invalid');
            if ($(`error_${campo}`)) $(`error_${campo}`).textContent = mensajes[0];
        });
    }

    $('formProveedor').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar($('btnGuardarProveedor'), async () => {
            errorModal('errorFormularioProveedor');
            $('formProveedor').querySelectorAll('.is-invalid').forEach(c => c.classList.remove('is-invalid'));

            const datos = Object.fromEntries(new FormData(e.target));
            delete datos._token;
            const editando = proveedorId !== null;

            await peticion(editando ? `${base}/${proveedorId}` : base, editando ? 'PUT' : 'POST', datos);
            modalProveedor.hide();
            aviso(editando ? 'Proveedor actualizado correctamente.' : 'Proveedor registrado correctamente.');
            await cargarProveedores().catch(error => aviso(error.message, false));
        }, mostrarErroresFormulario);
    });

    $('departamento_id').addEventListener('change', e => cargarMunicipios(e.target.value).catch(error => errorModal('errorFormularioProveedor', error.message)));
    $('rtn').addEventListener('input', e => e.target.value = e.target.value.replace(/\D/g, '').slice(0, 14));

    // DETALLES Y ESTADOS
    async function abrirDetalle(id) {
        const p = await peticion(`${base}/${id}`);
        const campos = [
            ['Nombre', p.nombre], ['RTN', p.rtn],
            ['Departamento', p.municipio?.departamento?.nombre], ['Municipio', p.municipio?.nombre],
            ['Teléfono', p.telefono], ['Correo', p.correo],
            ['Dirección', p.direccion], ['Estado', p.activo ? 'Activo' : 'Inactivo'],
            ['Marcas asociadas', p.marcas_count], ['Productos asociados', p.productos_count]
        ];

        $('detalleProveedor').innerHTML = campos.map(([titulo, valor]) => `<div class="col-md-6"><small class="text-muted">${titulo}</small><div class="fw-semibold">${escapar(valor ?? 'No registrado')}</div></div>`).join('');
        $('detalleMarcasProveedor').innerHTML = p.marcas.map(m => `<span class="badge text-bg-light border">${escapar(m.nombre)}</span>`).join('') || '<span class="text-muted">Sin marcas asociadas.</span>';
        modalDetalle.show();
    }

    function abrirEstado(id) {
        const p = proveedores.find(p => String(p.id) === String(id));
        if (!p) return;

        cambioEstado = {id: p.id, activo: !p.activo};
        errorModal('errorEstadoProveedor');
        $('tituloEstadoProveedor').textContent = p.activo ? 'Desactivar proveedor' : 'Activar proveedor';
        $('mensajeEstadoProveedor').textContent = `¿Deseas ${p.activo ? 'desactivar' : 'activar'} a ${p.nombre}?`;
        $('btnConfirmarEstadoProveedor').className = p.activo ? 'cat-btn-peligro' : 'cat-btn-guardar';
        $('btnConfirmarEstadoProveedor').textContent = p.activo ? 'Desactivar' : 'Activar';
        modalEstado.show();
    }

    $('btnConfirmarEstadoProveedor').addEventListener('click', e => {
        ejecutar(e.currentTarget, async () => {
            const resultado = await peticion(`${base}/${cambioEstado.id}/estado`, 'PATCH', {activo: cambioEstado.activo});
            modalEstado.hide();
            aviso(resultado.message);
            await cargarProveedores().catch(error => aviso(error.message, false));
        }, error => errorModal('errorEstadoProveedor', error.message));
    });

    // ADMINISTRACIÓN DE MARCAS
    async function abrirMarcas(id) {
        proveedorComercial = id;
        errorModal('errorMarcasProveedor');
        $('buscarMarcaProveedor').value = '';

        const [proveedor, marcas] = await Promise.all([peticion(`${base}/${id}`), peticion(app.dataset.marcas)]);
        const seleccionadas = proveedor.marcas.map(m => String(m.id));

        $('nombreMarcasProveedor').textContent = proveedor.nombre;
        $('listaMarcasProveedor').innerHTML = marcas.map(m => `
            <div class="col-md-4 marca-proveedor" data-nombre="${escapar(normalizar(m.nombre))}">
                <div class="form-check border rounded-3 p-3 ps-5">
                    <input class="form-check-input" type="checkbox" name="marcas[]" id="marcaProveedor${m.id}" value="${m.id}" ${seleccionadas.includes(String(m.id)) ? 'checked' : ''}>
                    <label class="form-check-label" for="marcaProveedor${m.id}">${escapar(m.nombre)}</label>
                </div>
            </div>`).join('');
        modalMarcas.show();
    }

    $('buscarMarcaProveedor').addEventListener('input', e => {
        const busqueda = normalizar(e.target.value);
        $('listaMarcasProveedor').querySelectorAll('.marca-proveedor').forEach(marca => marca.classList.toggle('d-none', !marca.dataset.nombre.includes(busqueda)));
    });

    $('formMarcasProveedor').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar(e.target.querySelector('[type="submit"]'), async () => {
            const marcas = [...e.target.querySelectorAll('input[name="marcas[]"]:checked')].map(m => Number(m.value));
            const resultado = await peticion(`${base}/${proveedorComercial}/marcas`, 'PUT', {marcas});
            modalMarcas.hide();
            aviso(resultado.message);
            await cargarProveedores().catch(error => aviso(error.message, false));
        }, error => errorModal('errorMarcasProveedor', error.message));
    });

    // PRODUCTOS Y COSTOS
    async function cargarProductosProveedor() {
        [productos, disponibles] = await Promise.all([
            peticion(`${base}/${proveedorComercial}/productos`),
            peticion(`${base}/${proveedorComercial}/productos-disponibles`)
        ]);
        opcionesSelect('producto_id', disponibles, 'Seleccione un producto');
        renderizarProductosProveedor();
    }

    async function abrirProductos(id) {
        proveedorComercial = id;
        const proveedor = proveedores.find(p => String(p.id) === String(id));
        $('nombreProductosProveedor').textContent = proveedor?.nombre || 'Proveedor';
        $('formProductoProveedor').reset();
        $('buscarProductoProveedor').value = '';
        errorModal('errorProductosProveedor');

        await cargarProductosProveedor();
        modalProductos.show();
    }

    function renderizarProductosProveedor() {
        const busqueda = normalizar($('buscarProductoProveedor').value);
        const filtrados = productos.filter(p => normalizar([p.nombre, p.marca?.nombre, p.pivot.codigo_proveedor].join(' ')).includes(busqueda));

        $('tablaProductosProveedor').innerHTML = filtrados.map(p => `
            <tr>
                <td><strong>${escapar(p.nombre)}</strong><div class="cat-descripcion">${escapar(p.tienda?.nombre || '')}</div></td>
                <td>${escapar(p.marca?.nombre || 'Sin marca')}</td>
                <td>${moneda(p.pivot.costo_referencia)}</td>
                <td>${moneda(p.precio)}</td>
                <td>${escapar(p.pivot.codigo_proveedor || 'Sin código')}</td>
                <td>${estado(p.pivot.activo)}</td>
                <td>
                    <div class="cat-acciones">
                        ${boton('editarProducto', p.id, 'bi-pencil-square', 'Editar costo comercial', 'editar')}
                        ${boton('estadoProducto', p.id, 'bi-power', p.pivot.activo ? 'Desactivar oferta' : 'Activar oferta', p.pivot.activo ? 'borrar' : '')}
                        ${boton('comparar', p.id, 'bi-bar-chart', 'Comparar costos')}
                    </div>
                </td>
            </tr>`).join('') || filaVacia(7, 'No se encontraron productos asociados.');
    }

    function completarProducto(id) {
        const producto = productos.find(p => String(p.id) === String(id));
        $('costo_referencia').value = producto?.pivot.costo_referencia ?? '';
        $('codigo_proveedor').value = producto?.pivot.codigo_proveedor ?? '';
    }

    $('producto_id').addEventListener('change', e => completarProducto(e.target.value));
    $('buscarProductoProveedor').addEventListener('input', renderizarProductosProveedor);

    $('btnLimpiarProductoProveedor').addEventListener('click', () => {
        $('formProductoProveedor').reset();
        errorModal('errorProductosProveedor');
    });

    $('formProductoProveedor').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar(e.target.querySelector('[type="submit"]'), async () => {
            errorModal('errorProductosProveedor');
            const datos = Object.fromEntries(new FormData(e.target));
            const producto = productos.find(p => String(p.id) === String(datos.producto_id));

            if (!datos.producto_id) throw new Error('Selecciona un producto.');
            if (producto && !producto.pivot.activo && !window.confirm('Guardar estos datos también reactivará la oferta. ¿Deseas continuar?')) return;

            datos.costo_referencia = datos.costo_referencia === '' ? null : datos.costo_referencia;
            datos.codigo_proveedor = datos.codigo_proveedor.trim() || null;

            const resultado = await peticion(`${base}/${proveedorComercial}/productos`, 'POST', datos);
            aviso(resultado.message);
            await cargarProductosProveedor();
            await cargarProveedores();
            e.target.reset();
        }, error => errorModal('errorProductosProveedor', error.message));
    });

    // COMPARACIÓN DE COSTOS
    function cambiarModal(actual, siguiente, elemento) {
        elemento.addEventListener('hidden.bs.modal', () => siguiente.show(), {once: true});
        actual.hide();
    }

    async function abrirComparar(id) {
        const resultado = await peticion(`${base}/comparar/${id}`);
        $('nombreProductoComparar').textContent = resultado.producto.nombre;
        $('precioProductoComparar').textContent = `Precio de venta: ${moneda(resultado.producto.precio)}`;

        const menor = Number(resultado.proveedores[0]?.pivot.costo_referencia ?? 0);
        $('tablaCompararCostos').innerHTML = resultado.proveedores.map(p => {
            const diferencia = Math.round((Number(p.pivot.costo_referencia) - menor) * 100) / 100;
            return `<tr><td>${escapar(p.nombre)}</td><td>${moneda(p.pivot.costo_referencia)}</td><td>${diferencia === 0 ? '<span class="text-success fw-semibold">Menor costo</span>' : '+' + moneda(diferencia)}</td></tr>`;
        }).join('') || filaVacia(3, 'No hay proveedores activos con costos registrados.');

        cambiarModal(modalProductos, modalComparar, $('modalProductosProveedor'));
    }

    $('btnVolverProductosProveedor').addEventListener('click', () => cambiarModal(modalComparar, modalProductos, $('modalCompararCostos')));

    // EVENTOS DE LAS TABLAS
    $('tablaProveedores').addEventListener('click', e => {
        const btn = e.target.closest('[data-accion]');
        if (!btn) return;

        const id = btn.dataset.id;
        const acciones = {
            detalle: () => abrirDetalle(id),
            editar: () => abrirFormulario(id),
            estado: () => abrirEstado(id),
            marcas: () => abrirMarcas(id),
            productos: () => abrirProductos(id)
        };
        ejecutar(btn, acciones[btn.dataset.accion], error => aviso(error.message, false));
    });

    $('tablaProductosProveedor').addEventListener('click', e => {
        const btn = e.target.closest('[data-accion]');
        if (!btn) return;

        ejecutar(btn, async () => {
            const id = btn.dataset.id;
            const producto = productos.find(p => String(p.id) === String(id));
            errorModal('errorProductosProveedor');

            if (btn.dataset.accion === 'editarProducto') {
                if (!disponibles.some(p => String(p.id) === String(id))) throw new Error('Este producto está inactivo o su marca ya no pertenece al proveedor.');
                $('producto_id').value = id;
                completarProducto(id);
                $('producto_id').focus();
            }

            if (btn.dataset.accion === 'estadoProducto') {
                const activo = !producto.pivot.activo;
                if (!window.confirm(`¿Deseas ${activo ? 'activar' : 'desactivar'} esta oferta comercial?`)) return;
                const resultado = await peticion(`${base}/${proveedorComercial}/productos/${id}/estado`, 'PATCH', {activo});
                aviso(resultado.message);
                await cargarProductosProveedor();
                await cargarProveedores();
            }

            if (btn.dataset.accion === 'comparar') await abrirComparar(id);
        }, error => errorModal('errorProductosProveedor', error.message));
    });

    $('btnNuevoProveedor').addEventListener('click', e => ejecutar(e.currentTarget, () => abrirFormulario(), error => aviso(error.message, false)));
    $('buscarProveedor').addEventListener('input', renderizarProveedores);
    $('filtroEstado').addEventListener('change', renderizarProveedores);

    cargarProveedores().catch(error => {
        $('tablaProveedores').innerHTML = filaVacia(8, 'No se pudieron cargar los proveedores.');
        aviso(error.message, false);
    });
});