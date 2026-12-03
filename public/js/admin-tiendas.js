document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appTiendas');
    if (!app) return;
    const urlBase = app.dataset.base;
    const urlListado = app.dataset.listado;
    const urlDepartamentos = app.dataset.departamentos;
    const form = document.getElementById('formTienda');
    const token = form.querySelector('[name="_token"]').value;

    const tabla = document.getElementById('tablaTiendas');
    const buscador = document.getElementById('buscarTienda');
    const filtroEstado = document.getElementById('filtroEstado');
    const aviso = document.getElementById('avisoTiendas');
    const departamento = document.getElementById('departamento_id');
    const municipio = document.getElementById('municipio_id');
    const btnGuardar = document.getElementById('btnGuardarTienda');
    const btnConfirmarEstado = document.getElementById('btnConfirmarEstado');

    //los que son los modelas 4 para ver tienda, detalles, los productos y el estado(activo/inactivo)
    const modalTienda = new bootstrap.Modal(document.getElementById('modalTienda'));
    const modalDetalle = new bootstrap.Modal(document.getElementById('modalDetalleTienda'));
    const modalProductos = new bootstrap.Modal(document.getElementById('modalProductosTienda'));
    const modalEstado = new bootstrap.Modal(document.getElementById('modalEstadoTienda'));
    let tiendas = [];
    let departamentos = [];
    let tiendaEstado = null;
    let solicitudMunicipios = 0;
    let temporizadorAviso;
    const campos = [
        'nombre',
        'razon_social',
        'rtn',
        'codigo_establecimiento',
        'departamento_id',
        'municipio_id',
        'direccion',
        'telefono',
        'correo'
    ];

    //Para peticiones para el servidoe
    async function peticion(url, metodo = 'GET', cuerpo = null) {
        const opciones = {
            method: metodo, headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (cuerpo !== null) {
            opciones.body = JSON.stringify(cuerpo);
        }
        const respuesta = await fetch(url, opciones);
        const datos = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok) {
            const error = new Error(datos.message || 'No se pudo completar la operación');
            error.status = respuesta.status;
            error.datos = datos;
            throw error;
        }
        return datos;
    }

    // Notificaciones
    function mostrarAviso(mensaje, tipo = 'success') {
        clearTimeout(temporizadorAviso);
        aviso.className = `alert alert-${tipo}`;
        aviso.textContent = mensaje;
        temporizadorAviso = setTimeout(() => {
            aviso.className = 'd-none';
        }, 5000);
    }

    // Funciones para hace la tabla
    function crearCelda(texto) {
        const td = document.createElement('td');
        td.textContent = texto ?? 'Sin registrar';
        return td;
    }

    function crearEstado(activa) {
        const estado = document.createElement('span');
        estado.className = activa ? 'badge text-bg-success' : 'badge text-bg-secondary';
        estado.textContent = activa ? 'Activa' : 'Inactiva';
        return estado;
    }

    function crearBoton(icono, titulo, clase, accion) {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = `btn btn-sm ${clase}`;
        boton.title = titulo;
        boton.setAttribute('aria-label', titulo);
        const i = document.createElement('i');
        i.className = `bi ${icono}`;
        boton.appendChild(i);
        boton.addEventListener('click', accion);
        return boton;
    }

    function crearFila(tienda) {
        const tr = document.createElement('tr');

        // Nombre
        const tdNombre = document.createElement('td');
        const nombre = document.createElement('strong');
        nombre.textContent = tienda.nombre;
        const direccion = document.createElement('small');
        direccion.className = 'd-block text-muted mt-1';
        direccion.textContent = tienda.direccion;
        tdNombre.append(nombre, direccion);

        // RTN
        const tdRtn = crearCelda(tienda.rtn);

        // Ubicacion
        const tdUbicacion = document.createElement('td');
        const nombreMunicipio = document.createElement('span');
        nombreMunicipio.textContent = tienda.municipio?.nombre ?? 'Sin municipio';
        const nombreDepartamento = document.createElement('small');
        nombreDepartamento.className = 'd-block text-muted';
        nombreDepartamento.textContent = tienda.municipio?.departamento?.nombre ?? '';
        tdUbicacion.append(nombreMunicipio,nombreDepartamento);

        // Telefono
        const tdTelefono = crearCelda(
            tienda.telefono || 'Sin registrar'
        );

        // Cantidad de productos
        const tdProductos = document.createElement('td');
        const btnProductos = document.createElement('button');
        btnProductos.type = 'button';
        btnProductos.className = 'btn btn-sm btn-outline-dark';
        btnProductos.textContent = `${tienda.productos_count ?? 0} productos`;
        btnProductos.addEventListener('click', () => {
            verProductos(tienda);
        });
        tdProductos.appendChild(btnProductos);

        // Estado
        const tdEstado = document.createElement('td');
        tdEstado.appendChild(crearEstado(tienda.activa));

        // Acciones
        const tdAcciones = document.createElement('td');
        tdAcciones.className = 'text-end';
        const acciones = document.createElement('div');
        acciones.className = 'd-flex justify-content-end gap-2 flex-nowrap';
        acciones.append(
            crearBoton('bi-eye','Consultar sucursal','btn-outline-secondary',() => verDetalle(tienda) ),
            crearBoton('bi-pencil-square','Editar sucursal','btn-outline-dark',() => abrirEditar(tienda)),
            crearBoton( 'bi-power', tienda.activa ? 'Desactivar' : 'Activar', tienda.activa ? 'btn-outline-danger' : 'btn-outline-success',() => abrirCambioEstado(tienda)));

        tdAcciones.appendChild(acciones);
        tr.append(tdNombre,tdRtn,tdUbicacion,tdTelefono,tdProductos,tdEstado,tdAcciones);
        return tr;
    }

    // Listado buscador y filtros
    function actualizarContadores() {
        const activas = tiendas.filter(t => t.activa).length;
        document.getElementById('totalTiendas').textContent = tiendas.length;
        document.getElementById('totalActivas').textContent = activas;
        document.getElementById('totalInactivas').textContent = tiendas.length - activas;
    }

    function normalizar(texto) {
        return String(texto ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
    }

    function pintarTiendas() {
        const texto = normalizar(buscador.value);
        const estado = filtroEstado.value;
        const visibles = tiendas.filter(tienda => {
            const contenido = normalizar([
                tienda.nombre,
                tienda.rtn,
                tienda.razon_social,
                tienda.direccion,
                tienda.telefono,
                tienda.municipio?.nombre,
                tienda.municipio?.departamento?.nombre
            ].join(' '));
            const coincideTexto = contenido.includes(texto);
            const coincideEstado = estado === 'todos' || (estado === 'activas' && tienda.activa) || (estado === 'inactivas' && !tienda.activa);
            return coincideTexto && coincideEstado;
        });
        tabla.replaceChildren();
        document.getElementById('contadorTiendas').textContent =`${visibles.length} registros`;

        if (visibles.length === 0) {
            const tr = document.createElement('tr');
            const td = crearCelda('No se encontraron sucursales');
            td.colSpan = 7;
            td.className = 'text-center text-muted py-4';
            tr.appendChild(td);
            tabla.appendChild(tr);
            return;
        }
        visibles.forEach(tienda => {
            tabla.appendChild(crearFila(tienda));
        });
    }

    async function cargarTiendas() {
        try {
            tiendas = await peticion(urlListado);
            actualizarContadores();
            pintarTiendas();
        } catch (error) {
            mostrarAviso(error.message, 'danger');
            tabla.replaceChildren();
            const tr = document.createElement('tr');
            const td = crearCelda('No se pudo cargar el listado.');
            td.colSpan = 7;
            td.className = 'text-center py-4';
            tr.appendChild(td);
            tabla.appendChild(tr);
        }
    }

    // Deptos y municipios
    async function cargarDepartamentos() {
        if (departamentos.length === 0) {
            departamentos = await peticion(urlDepartamentos);
        }
        departamento.replaceChildren(new Option('Seleccione un departamento', ''));
        departamentos.forEach(registro => {
            departamento.add(new Option( `${registro.codigo} - ${registro.nombre}`, registro.id));
        });
    }

    async function cargarMunicipios(departamentoId, municipioId = null) {
        const solicitud = ++solicitudMunicipios;
        municipio.disabled = true;
        municipio.replaceChildren( new Option(departamentoId ? 'Cargando municipios...' : 'Seleccione un departamento primero', ''));

        if (!departamentoId) return;

        try {
            const registros = await peticion(`${urlBase}/departamentos/${departamentoId}/municipios`);
            // no carga datos de antes
            if (solicitud !== solicitudMunicipios) return;
            municipio.replaceChildren(new Option('Seleccione un municipio', ''));
            registros.forEach(registro => {
                municipio.add(new Option( `${registro.codigo} - ${registro.nombre}`, registro.id));
            });
            municipio.disabled = false;
            if (municipioId !== null) {
                municipio.value = String(municipioId);
            }
        } catch (error) {
            if (solicitud !== solicitudMunicipios) return;
            municipio.replaceChildren(new Option('No se pudieron cargar los municipios', ''));
            mostrarErrorFormulario(error.message);
        }
    }

    // VALIDACIONES
    function limpiarErrores() {
        campos.forEach(campo => {
            const input = document.getElementById(campo);
            const error = document.getElementById(`error_${campo}`);
            input.classList.remove('is-invalid');
            error.textContent = '';
        });
        const errorGeneral = document.getElementById('errorFormularioTienda');
        errorGeneral.textContent = '';
        errorGeneral.classList.add('d-none');
    }

    function mostrarErrorFormulario(mensaje) {
        const errorGeneral = document.getElementById('errorFormularioTienda');
        errorGeneral.textContent = mensaje;
        errorGeneral.classList.remove('d-none');
    }

    function mostrarErroresValidacion(errores) {
        Object.entries(errores).forEach(([campo, mensajes]) => {
            const input = document.getElementById(campo);
            const error = document.getElementById(`error_${campo}`);
            if (input && error) {
                input.classList.add('is-invalid');
                error.textContent = mensajes[0];
            }
        });
    }

    // REGISTRO DE SUCURSALES
    async function abrirNueva() {
        form.reset();
        limpiarErrores();
        form.dataset.id = '';
        document.getElementById('tituloModalTienda').textContent = 'Nueva sucursal';
        try {
            await cargarDepartamentos();
            await cargarMunicipios('');
            modalTienda.show();
        } catch (error) {
            mostrarAviso(error.message, 'danger');
        }
    }

    // EDICIÓN DE SUCURSALES
    async function abrirEditar(tienda) {
        form.reset();
        limpiarErrores();
        try {
            const datos = await peticion(`${urlBase}/${tienda.id}`);
            form.dataset.id = datos.id;
            document.getElementById('tituloModalTienda').textContent = 'Editar sucursal';
            await cargarDepartamentos();
            campos.forEach(campo => {
                if (campo !== 'departamento_id' && campo !== 'municipio_id') {
                    document.getElementById(campo).value = datos[campo] ?? '';
                }
            });
            departamento.value = datos.municipio?.departamento_id ?? '';
            await cargarMunicipios(departamento.value, datos.municipio_id );
            modalTienda.show();
        } catch (error) {mostrarAviso(error.message, 'danger');}
    }

    // GUARDAR SUCURSAL
    form.addEventListener('submit', async evento => {
        evento.preventDefault();
        limpiarErrores();
        const id = form.dataset.id;
        const cuerpo = {};
        campos.forEach(campo => {
            const valor = document.getElementById(campo).value.trim();
            cuerpo[campo] = valor === '' ? null : valor;
        });
        btnGuardar.disabled = true;
        btnGuardar.textContent = 'Guardando...';
        try {
            await peticion(id ? `${urlBase}/${id}` : urlBase,id ? 'PUT' : 'POST',cuerpo);
            modalTienda.hide();
            mostrarAviso(id ? 'Sucursal actualizada correctamente.' : 'Sucursal registrada correctamente.');
            await cargarTiendas();
        } catch (error) {
            if (error.status === 422) {
                mostrarErroresValidacion(error.datos.errors ?? {});
                mostrarErrorFormulario('Verifique los campos señalados.');
            } else {mostrarErrorFormulario(error.message);}
        } finally {
            btnGuardar.disabled = false;
            btnGuardar.textContent = 'Guardar sucursal';
        }
    });

    // CONSULTAR DETALLES
    async function verDetalle(tienda) {
        try {
            const datos = await peticion(`${urlBase}/${tienda.id}`);
            const detalle =document.getElementById('detalleTienda');
            detalle.replaceChildren();
            const informacion = [
                ['Nombre', datos.nombre],
                ['Razón social', datos.razon_social],
                ['RTN', datos.rtn],
                ['Código de establecimiento', datos.codigo_establecimiento],
                ['Departamento', datos.municipio?.departamento?.nombre],
                ['Municipio', datos.municipio?.nombre],
                ['Código municipal', datos.municipio?.codigo],
                ['Dirección', datos.direccion],
                ['Teléfono', datos.telefono],
                ['Correo electrónico', datos.correo],
                ['Productos asociados', datos.productos_count ?? 0],
                ['Estado', datos.activa ? 'Activa' : 'Inactiva']
            ];

            informacion.forEach(([etiqueta, valor]) => {
                const dt = document.createElement('dt');
                dt.className = 'col-sm-5 mb-2';
                dt.textContent = etiqueta;
                const dd = document.createElement('dd');
                dd.className = 'col-sm-7 mb-3';
                dd.textContent = valor ?? 'Sin registrar';
                detalle.append(dt, dd);
            });
            modalDetalle.show();
        } catch (error) { mostrarAviso(error.message, 'danger');}
    }

    // CONSULTAR PRODUCTOS
    async function verProductos(tienda) {
        try {
            const productos = await peticion(`${urlBase}/${tienda.id}/productos`);
            document.getElementById('nombreTiendaProductos' ).textContent = tienda.nombre;
            document.getElementById('cantidadProductosTienda').textContent = `${productos.length} productos asociados`;
            const tablaProductos = document.getElementById('tablaProductosTienda');
            tablaProductos.replaceChildren();
            if (productos.length === 0) {
                const tr = document.createElement('tr');
                const td = crearCelda('Esta sucursal todavía no tiene productos.');
                td.colSpan = 3;
                td.className = 'text-center text-muted py-4';
                tr.appendChild(td);
                tablaProductos.appendChild(tr);
            } else {
                productos.forEach(producto => {
                    const tr = document.createElement('tr');
                    const precio = producto.precio == null ? 'Sin precio' : new Intl.NumberFormat('es-HN', {style: 'currency', currency: 'HNL' }).format(Number(producto.precio));
                    const tdEstado = document.createElement('td');
                    const estado = document.createElement('span');
                    estado.className = producto.activo ? 'badge text-bg-success' : 'badge text-bg-secondary';
                    estado.textContent = producto.activo ? 'Activo' : 'Inactivo';
                    tdEstado.appendChild(estado);
                    tr.append(crearCelda(producto.nombre),crearCelda(precio),tdEstado);
                    tablaProductos.appendChild(tr);
                });
            }
            modalProductos.show();
        } catch (error) {mostrarAviso(error.message, 'danger'); }
    }

    // ACTIVAR Y DESACTIVAR SUCURSALES
    function abrirCambioEstado(tienda) {
        tiendaEstado = tienda;
        const accion = tienda.activa ? 'Desactivar': 'Activar';
        document.getElementById('tituloEstadoTienda').textContent = `${accion} sucursal`;
        document.getElementById('mensajeEstadoTienda').textContent =`¿Seguro que desea ${accion.toLowerCase()} la sucursal ${tienda.nombre}?`;
        btnConfirmarEstado.textContent = accion;
        btnConfirmarEstado.className = tienda.activa ? 'btn btn-danger' : 'btn btn-success';
        modalEstado.show();
    }

    btnConfirmarEstado.addEventListener('click', async () => {
        if (!tiendaEstado) return;
        btnConfirmarEstado.disabled = true;

        try {
            const datos = await peticion(`${urlBase}/${tiendaEstado.id}/estado`,'PATCH',{activa: !tiendaEstado.activa});
            modalEstado.hide();
            mostrarAviso(datos.message);
            tiendaEstado = null;
            await cargarTiendas();
        } catch (error) {
            modalEstado.hide();
            mostrarAviso(error.message, 'danger');
        } finally {btnConfirmarEstado.disabled = false;}
    });

    // EVENTOS DE LA INTERFAZ
    document.getElementById('btnNuevaTienda').addEventListener('click', abrirNueva);
    buscador.addEventListener('input', pintarTiendas);
    filtroEstado.addEventListener('change', pintarTiendas);
    departamento.addEventListener('change', () => {
        cargarMunicipios(departamento.value);
    });

    // Carga inicial
    cargarTiendas();
});