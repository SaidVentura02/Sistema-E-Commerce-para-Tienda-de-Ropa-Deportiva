document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appCompras');
    if (!app) return;

    const $ = id => document.getElementById(id);
    const moneda = valor => 'L ' + Number(valor || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const numero = valor => Number(valor || 0).toLocaleString('en-US');
    const escapar = valor => String(valor ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const normalizar = valor => String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const fecha = valor => valor ? String(valor).slice(0, 10).split('-').reverse().join('/') : '—';
    const ruta = (nombre, id) => app.dataset[nombre].replace('__ID__', encodeURIComponent(id));
    const filtros = {proveedor_id: 'filtroProveedorCompras', tienda_id: 'filtroTiendaCompras', estado: 'filtroEstadoCompras', historica: 'filtroHistoricaCompras', desde: 'filtroDesdeCompras', hasta: 'filtroHastaCompras'};

    const modalCompra = bootstrap.Modal.getOrCreateInstance($('modalCompra'));
    const modalMercancia = bootstrap.Modal.getOrCreateInstance($('modalMercanciaCompra'));
    const modalComparar = bootstrap.Modal.getOrCreateInstance($('modalCompararCompra'));
    const modalDetalle = bootstrap.Modal.getOrCreateInstance($('modalDetalleCompra'));
    const modalAnular = bootstrap.Modal.getOrCreateInstance($('modalAnularCompra'));
    const modalPagar = bootstrap.Modal.getOrCreateInstance($('modalPagarCompra'));
    const modalRecibir = bootstrap.Modal.getOrCreateInstance($('modalRecibirCompra'));

    let compraRecibir = null, recibiendo = false, cargandoRecepcion = false;
    let compraPagar = null, cuentasPago = [], procesandoPago = false, generandoReferencia = false, regresoPagoDetalle = false, cargandoPago = false;
    let secuenciaPago = 0, secuenciaReferencia = 0;
    let compraConsultada = null, compraAnular = null;
    let anulando = false, volverDetalle = false, secuenciaDetalle = 0;


    let paginaActual = 1, ultimaPagina = 1, temporizador, secuencia = 0;
    let catalogos = null, tasas = [], detalles = [], mercancia = [];
    let proveedorAnterior = '', tiendaAnterior = '', fechaAnterior = '';
    let guardando = false, navegando = false, cargandoFormulario = false, cargandoTasas = false, cargandoStock = false;
    let secuenciaMercancia = 0, secuenciaTasas = 0, sesionFormulario = 0;

    //solicitudes al servidor
    async function solicitar(url, metodo = 'GET', contenido = null) {
        const opciones = {
            method: metodo,
            credentials: 'same-origin',
            headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': app.dataset.csrf}
        };

        if (contenido !== null) {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(contenido);
        }

        const respuesta = await fetch(url, opciones);
        const datos = await respuesta.json().catch(() => null);

        if (!respuesta.ok || !datos) {
            const error = new Error(Object.values(datos?.errors || {}).flat()[0] || datos?.message || 'No se pudo completar la solicitud.');
            error.errores = datos?.errors || {};
            error.estado = respuesta.status;
            throw error;
        }

        return datos;
    }

    //mensajes y notificaciones
    function avisar(mensaje, tipo = 'danger', enfocar = false) {
        const aviso = $('avisoCompras');
        aviso.className = `alert alert-${tipo}`;
        aviso.textContent = mensaje;

        if (enfocar) {
            aviso.scrollIntoView({behavior: 'smooth', block: 'center'});
            aviso.focus({preventScroll: true});
        }
    }

    function limpiarAviso() {
        $('avisoCompras').className = 'd-none';
        $('avisoCompras').textContent = '';
    }

    function mostrarError(id, error) {
        const elemento = $(id);
        const mensajes = Object.values(error?.errores || {}).flat();
        elemento.className = 'alert alert-danger';
        elemento.innerHTML = mensajes.length ? mensajes.map(m => `<div>${escapar(m)}</div>`).join('') : escapar(error?.message || error);
        elemento.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        elemento.focus({preventScroll: true});
    }

    function limpiarError(id) {
        $(id).className = 'alert alert-danger d-none';
        $(id).textContent = '';
    }

    //catalogos y opciones
    function llenarSelect(id, datos, textoInicial, campoActivo = null, soloActivos = false) {
        const select = $(id), anterior = select.value;
        const registros = soloActivos && campoActivo ? datos.filter(d => Number(d[campoActivo]) === 1) : datos;

        select.innerHTML = `<option value="">${escapar(textoInicial)}</option>` + registros.map(d => `<option value="${escapar(d.id)}">${escapar(d.nombre)}${campoActivo && Number(d[campoActivo]) !== 1 ? ' (Inactivo)' : ''}</option>`).join('');
        select.value = anterior;
        if (select.selectedIndex === -1) select.value = '';
    }

    async function cargarCatalogos() {
        catalogos = await solicitar(app.dataset.catalogos);
        llenarSelect('filtroProveedorCompras', catalogos.proveedores, 'Todos los proveedores', 'activo');
        llenarSelect('filtroTiendaCompras', catalogos.tiendas, 'Todas las sucursales', 'activa');
        $('filtroDesdeCompras').max = catalogos.fecha_actual;
        $('filtroHastaCompras').max = catalogos.fecha_actual;
        $('btnNuevaCompra').disabled = cargandoFormulario;
    }

    function prepararSelectsFormulario() {
        llenarSelect('compraProveedor', catalogos.proveedores, 'Seleccionar proveedor', 'activo', true);
        llenarSelect('compraTienda', catalogos.tiendas, 'Seleccionar sucursal', 'activa', true);
        $('compraFecha').max = catalogos.fecha_actual;
    }

        //tooltips de botones
    function inicializarTooltips(contenedor = app) {
        contenedor.querySelectorAll('button[title]').forEach(boton => {
            if (!boton.disabled) {
                bootstrap.Tooltip.getOrCreateInstance(boton, {trigger: 'hover focus', placement: 'top', container: 'body', delay: {show: 200, hide: 50}});
            }
        });
    }

    function eliminarTooltips(contenedor) {
        contenedor.querySelectorAll('button').forEach(boton => {
            bootstrap.Tooltip.getInstance(boton)?.dispose();
        });
    }

    //listado principal
    function renderResumen(resumen) {
        $('totalBorradores').textContent = numero(resumen.borradores);
        $('totalPendientes').textContent = numero(resumen.pendientes_recepcion);
        $('totalRecibidas').textContent = numero(resumen.recibidas);
        $('totalAnuladas').textContent = numero(resumen.anuladas);
        $('totalHistoricas').textContent = numero(resumen.historicas);
        $('importePagadoCompras').textContent = moneda(resumen.importe_pagado);
    }

    function etiquetaEstado(estado) {
        const estados = {
            BORRADOR: ['secondary', 'Borrador'],
            PENDIENTE_RECEPCION: ['warning', 'Pendiente de recepción'],
            RECIBIDA: ['success', 'Recibida'],
            ANULADA: ['danger', 'Anulada']
        };

        const [color, texto] = estados[estado] || ['secondary', estado];
        return `<span class="badge text-bg-${color}">${escapar(texto)}</span>`;
    }

    function etiquetaPago(estado) {
        const aprobado = estado === 'APROBADO';
        return `<span class="badge text-bg-${aprobado ? 'success' : 'secondary'}">${aprobado ? 'Pagado' : 'Pendiente'}</span>`;
    }

    function renderTabla(compras) {
        eliminarTooltips($('tablaCompras'));
        if (!compras.length) {
            $('tablaCompras').innerHTML = `<tr><td colspan="9" class="text-center py-5"><i class="bi bi-clipboard-x fs-1 text-muted"></i><h6 class="mt-3">No hay compras para mostrar</h6><p class="text-muted mb-0">Registra una compra o modifica los filtros de búsqueda.</p></td></tr>`;
            return;
        }

        $('tablaCompras').innerHTML = compras.map(c => `
            <tr>
                <td><strong>${escapar(c.numero_factura_proveedor)}</strong>${c.historica ? '<div><span class="badge text-bg-info">Histórica</span></div>' : ''}</td>
                <td>${escapar(c.proveedor?.nombre || '—')}</td>
                <td>${escapar(c.tienda?.nombre || '—')}</td>
                <td class="text-nowrap">${fecha(c.fecha_compra)}</td>
                <td class="text-center">${numero(c.unidades)}</td>
                <td class="text-end text-nowrap fw-semibold">${moneda(c.total)}</td>
                <td>${etiquetaPago(c.estado_pago)}</td>
                <td>${etiquetaEstado(c.estado_visible)}</td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-ver-compra="${escapar(c.id)}" title="Ver detalles"><i class="bi bi-eye"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-descargar-compra="${escapar(c.id)}" title="Descargar comprobante"><i class="bi bi-download"></i></button>
                    ${c.editable && !c.historica ? `<button type="button" class="btn btn-sm btn-outline-success" data-pagar-compra="${escapar(c.id)}" title="Pagar compra"><i class="bi bi-credit-card"></i></button>` : ''}
                    ${c.puede_recibirse && !c.historica ? `<button type="button" class="btn btn-sm btn-outline-success" data-recibir-compra="${escapar(c.id)}" title="Recibir mercancía"><i class="bi bi-box-seam"></i></button>` : ''}
                    ${c.editable ? `<button type="button" class="btn btn-sm btn-outline-primary" data-editar="${escapar(c.id)}" title="Editar compra"><i class="bi bi-pencil"></i></button><button type="button" class="btn btn-sm btn-outline-danger" data-anular-compra="${escapar(c.id)}" title="Anular compra"><i class="bi bi-x-circle"></i></button>` : ''}
                </td>
            </tr>
        `).join('');
    }

    function renderPaginacion(datos) {
        paginaActual = datos.current_page;
        ultimaPagina = datos.last_page;
        $('contadorCompras').textContent = `${numero(datos.total)} registros`;
        $('paginaCompras').textContent = `Mostrando ${datos.from || 0}–${datos.to || 0} de ${numero(datos.total)} · Página ${paginaActual} de ${ultimaPagina}`;
        $('btnComprasAnterior').disabled = paginaActual <= 1;
        $('btnComprasSiguiente').disabled = paginaActual >= ultimaPagina;
    }

    async function cargarCompras(pagina = 1) {
        const solicitud = ++secuencia, parametros = new URLSearchParams({page: pagina});
        const buscar = $('buscarCompras').value.trim();

        if (buscar) parametros.set('buscar', buscar);
        Object.entries(filtros).forEach(([campo, id]) => {
            if ($(id).value !== '') parametros.set(campo, $(id).value);
        });

        limpiarAviso();
        $('btnComprasAnterior').disabled = true;
        $('btnComprasSiguiente').disabled = true;
        $('tablaCompras').innerHTML = '<tr><td colspan="9" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Cargando compras...</td></tr>';

        try {
            const datos = await solicitar(`${app.dataset.listado}?${parametros}`);
            if (solicitud !== secuencia) return false;
            if (pagina > datos.compras.last_page) return cargarCompras(datos.compras.last_page);
            renderResumen(datos.resumen);
            renderTabla(datos.compras.data);
            renderPaginacion(datos.compras);
            return true;
        } catch (error) {
            if (solicitud !== secuencia) return false;
            avisar(error.message);
            $('tablaCompras').innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">No se pudo cargar el registro de compras.</td></tr>';
            $('contadorCompras').textContent = '—';
            $('paginaCompras').textContent = 'No disponible';
            return false;
        }
    }

    //navegacion entre modales
    function cambiarModal(origen, destino) {
        if (navegando) return;
        navegando = true;

        origen._element.addEventListener('hidden.bs.modal', () => {
            navegando = false;
            destino.show();
        }, {once: true});

        origen.hide();
    }

    $('modalMercanciaCompra').addEventListener('hidden.bs.modal', () => {
        if (!navegando) {
            renderDetalles();
            modalCompra.show();
        }
    });

    $('modalCompararCompra').addEventListener('hidden.bs.modal', () => {
        if (!navegando) modalMercancia.show();
    });

    $('modalCompra').addEventListener('hide.bs.modal', evento => {
        if (guardando && !navegando) evento.preventDefault();
    });

    $('modalCompra').addEventListener('hidden.bs.modal', () => {
        if (!navegando) {
            sesionFormulario++;
            secuenciaMercancia++;
            secuenciaTasas++;
        }
    });

    //formulario de compras
    function reiniciarFormulario() {
        sesionFormulario++;
        secuenciaMercancia++;
        secuenciaTasas++;
        $('formCompra').reset();
        $('compraId').value = '';
        detalles = [];
        mercancia = [];
        tasas = catalogos.tasas_impuesto || [];
        proveedorAnterior = '';
        tiendaAnterior = '';
        fechaAnterior = catalogos.fecha_actual;
        cargandoTasas = false;
        cargandoStock = false;
        prepararSelectsFormulario();
        $('compraFecha').value = catalogos.fecha_actual;
        $('tituloModalCompra').textContent = 'Nueva compra';
        $('btnGuardarCompra').innerHTML = '<i class="bi bi-floppy me-1"></i>Guardar borrador';
        limpiarError('errorModalCompra');
        renderDetalles();
        actualizarBotonesFormulario();
    }

    function actualizarBotonesFormulario() {
        const entidadesValidas = Boolean($('compraProveedor').value && $('compraTienda').value);
        $('btnAgregarMercancia').disabled = !entidadesValidas || guardando || cargandoTasas || cargandoStock;
        $('btnGuardarCompra').disabled = !entidadesValidas || !detalles.length || guardando || cargandoTasas || cargandoStock;

        const aviso = $('avisoMercanciaCompra');
        aviso.classList.toggle('d-none', entidadesValidas);
    }

    function abrirNuevaCompra() {
        if (!catalogos || cargandoFormulario) return;
        reiniciarFormulario();
        modalCompra.show();
    }

    async function abrirEdicion(id) {
        if (cargandoFormulario) return;
        cargandoFormulario = true;
        $('btnNuevaCompra').disabled = true;

        try {
            const respuesta = await solicitar(ruta('show', id));
            const compra = respuesta.compra;

            if (!compra.editable) throw new Error('La compra ya no se encuentra disponible para edición.');

            reiniciarFormulario();
            $('compraId').value = compra.id;
            $('compraProveedor').value = compra.proveedor_id;
            $('compraTienda').value = compra.tienda_id;
            $('compraFactura').value = compra.numero_factura_proveedor;
            $('compraFecha').value = String(compra.fecha_compra).slice(0, 10);
            $('compraObservaciones').value = compra.observaciones || '';

            proveedorAnterior = $('compraProveedor').value;
            tiendaAnterior = $('compraTienda').value;
            fechaAnterior = $('compraFecha').value;

            if (!proveedorAnterior || !tiendaAnterior) throw new Error('El proveedor o la sucursal de esta compra está inactivo.');

            const datosTasas = await solicitar(`${app.dataset.catalogos}?${new URLSearchParams({fecha_compra: fechaAnterior})}`);
            tasas = datosTasas.tasas_impuesto;

            detalles = compra.detalles.map(d => ({
                variante_id: Number(d.variante_id),
                producto_id: Number(d.variante.producto_id),
                producto: d.variante.producto?.nombre || 'Producto',
                marca: d.variante.producto?.marca?.nombre || '',
                sku: d.variante.sku,
                talla: d.variante.talla?.nombre || '—',
                color: d.variante.color?.nombre || '—',
                stock_sucursal: null,
                cantidad: String(d.cantidad),
                costo_unitario: String(d.costo_unitario),
                descuento: String(d.descuento),
                tasa_impuesto_id: d.tasa_impuesto_id ?? '',
                tasa_no_disponible: Number(d.tasa_impuesto) !== 0 && !d.tasa_impuesto_id
            }));

            $('tituloModalCompra').textContent = `Editar compra #${compra.id}`;
            $('btnGuardarCompra').innerHTML = '<i class="bi bi-floppy me-1"></i>Guardar cambios';

            await actualizarStockDetalles();
            renderDetalles();
            actualizarBotonesFormulario();
            modalCompra.show();
        } catch (error) {
            avisar(error.message, 'danger', true);
        } finally {
            cargandoFormulario = false;
            $('btnNuevaCompra').disabled = false;
        }
    }

    $('compraProveedor').addEventListener('change', () => {
        const nuevo = $('compraProveedor').value;

        if (detalles.length && nuevo !== proveedorAnterior && !window.confirm('Cambiar el proveedor eliminará la mercancía seleccionada. ¿Deseas continuar?')) {
            $('compraProveedor').value = proveedorAnterior;
            return;
        }

        if (nuevo !== proveedorAnterior) {
            secuenciaMercancia++;
            detalles = [];
            mercancia = [];
        }

        proveedorAnterior = nuevo;
        limpiarError('errorModalCompra');
        renderDetalles();
    });

    $('compraTienda').addEventListener('change', async () => {
        tiendaAnterior = $('compraTienda').value;
        mercancia = [];
        limpiarError('errorModalCompra');
        await actualizarStockDetalles();
    });

    $('compraFecha').addEventListener('change', async () => {
        const nuevaFecha = $('compraFecha').value;
        if (!nuevaFecha) return;

        const solicitud = ++secuenciaTasas, sesion = sesionFormulario;
        cargandoTasas = true;
        actualizarBotonesFormulario();

        try {
            const datos = await solicitar(`${app.dataset.catalogos}?${new URLSearchParams({fecha_compra: nuevaFecha})}`);
            if (solicitud !== secuenciaTasas || sesion !== sesionFormulario) return;

            tasas = datos.tasas_impuesto;
            fechaAnterior = nuevaFecha;

            detalles.forEach(d => {
                if (d.tasa_impuesto_id !== '' && !tasas.some(t => String(t.id) === String(d.tasa_impuesto_id))) {
                    d.tasa_impuesto_id = '';
                    d.tasa_no_disponible = true;
                }
            });

            renderDetalles();
            limpiarError('errorModalCompra');
        } catch (error) {
            if (solicitud !== secuenciaTasas || sesion !== sesionFormulario) return;
            $('compraFecha').value = fechaAnterior;
            mostrarError('errorModalCompra', error);
        } finally {
            if (solicitud === secuenciaTasas && sesion === sesionFormulario) {
                cargandoTasas = false;
                actualizarBotonesFormulario();
            }
        }
    });

    //existencias y mercancia del proveedor
    async function consultarMercancia() {
        const proveedor = $('compraProveedor').value, tienda = $('compraTienda').value;
        if (!proveedor || !tienda) return [];

        const datos = await solicitar(`${ruta('mercancia', proveedor)}?${new URLSearchParams({tienda_id: tienda})}`);
        return datos.mercancia;
    }

    async function actualizarStockDetalles() {
        const solicitud = ++secuenciaMercancia, sesion = sesionFormulario;
        detalles.forEach(d => d.stock_sucursal = null);
        cargandoStock = true;
        renderDetalles();

        try {
            if (!detalles.length || !$('compraTienda').value) return;

            const registros = await consultarMercancia();
            if (solicitud !== secuenciaMercancia || sesion !== sesionFormulario) return;

            mercancia = registros;
            const mapa = new Map(registros.map(m => [Number(m.variante_id), m]));

            detalles.forEach(d => {
                const variante = mapa.get(Number(d.variante_id));
                d.stock_sucursal = variante ? variante.stock_sucursal : null;
            });

            renderDetalles();
        } catch (error) {
            if (solicitud === secuenciaMercancia && sesion === sesionFormulario) mostrarError('errorModalCompra', error);
        } finally {
            if (solicitud === secuenciaMercancia && sesion === sesionFormulario) {
                cargandoStock = false;
                actualizarBotonesFormulario();
            }
        }
    }

    async function abrirMercancia() {
        if (!$('compraProveedor').value || !$('compraTienda').value || cargandoStock) return;

        limpiarError('errorMercanciaCompra');
        $('buscarMercanciaCompra').value = '';
        $('filtroMarcaMercancia').innerHTML = '<option value="">Todas las marcas</option>';
        $('filtroStockMercancia').value = '';
        $('tablaMercanciaCompra').innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Consultando mercancía...</td></tr>';
        $('contadorMercanciaDisponible').textContent = 'Consultando...';

        const proveedor = catalogos.proveedores.find(p => String(p.id) === $('compraProveedor').value);
        const tienda = catalogos.tiendas.find(t => String(t.id) === $('compraTienda').value);
        $('contextoMercanciaCompra').textContent = `${proveedor?.nombre || ''} · ${tienda?.nombre || ''}`;

        const solicitud = ++secuenciaMercancia, sesion = sesionFormulario;
        cargandoStock = true;
        actualizarBotonesFormulario();
        cambiarModal(modalCompra, modalMercancia);

        try {
            const registros = await consultarMercancia();
            if (solicitud !== secuenciaMercancia || sesion !== sesionFormulario) return;

            mercancia = registros;
            const marcas = [...new Set(mercancia.map(m => m.marca))].sort((a, b) => a.localeCompare(b, 'es'));
            $('filtroMarcaMercancia').innerHTML = '<option value="">Todas las marcas</option>' + marcas.map(m => `<option value="${escapar(m)}">${escapar(m)}</option>`).join('');
            renderMercancia();
        } catch (error) {
            if (solicitud !== secuenciaMercancia || sesion !== sesionFormulario) return;
            mercancia = [];
            $('tablaMercanciaCompra').innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">No se pudo consultar la mercancía.</td></tr>';
            mostrarError('errorMercanciaCompra', error);
        } finally {
            if (solicitud === secuenciaMercancia && sesion === sesionFormulario) {
                cargandoStock = false;
                actualizarBotonesFormulario();
            }
        }
    }

    function etiquetaStock(stock) {
        if (stock === null || stock === undefined) return '<span class="text-muted">—</span>';

        const cantidad = Number(stock), umbral = Number(catalogos.stock_minimo);
        const color = cantidad === 0 ? 'danger' : cantidad <= umbral ? 'warning' : 'success';

        return `<span class="badge text-bg-${color}">${numero(cantidad)}</span>`;
    }

    function renderMercancia() {
        eliminarTooltips($('tablaMercanciaCompra'));
        const palabras = normalizar($('buscarMercanciaCompra').value).split(/\s+/).filter(Boolean);
        const marca = $('filtroMarcaMercancia').value, stock = $('filtroStockMercancia').value;
        const seleccionados = new Set(detalles.map(d => Number(d.variante_id)));

        const disponibles = mercancia.filter(m => {
            const texto = normalizar([m.producto, m.marca, m.sku, m.talla, m.color].join(' '));
            return palabras.every(p => texto.includes(p)) && (!marca || m.marca === marca) && (!stock || m.alerta_stock === stock);
        });

        $('contadorMercanciaDisponible').textContent = `${numero(disponibles.length)} variantes`;
        $('contadorMercanciaSeleccionada').textContent = `${numero(detalles.length)} variantes seleccionadas`;

        if (!disponibles.length) {
            $('tablaMercanciaCompra').innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No se encontró mercancía con los filtros seleccionados.</td></tr>';
            return;
        }

        $('tablaMercanciaCompra').innerHTML = disponibles.map(m => {
            const agregado = seleccionados.has(Number(m.variante_id));

            return `<tr>
                <td><strong>${escapar(m.producto)}</strong><div class="small text-muted">${escapar(m.marca)}${Number(m.producto_activo) !== 1 ? ' · No publicado' : ''}</div></td>
                <td>${escapar(m.talla)} / ${escapar(m.color)}<div class="small text-muted">${escapar(m.sku)}</div></td>
                <td class="text-center">${etiquetaStock(m.stock_sucursal)}</td>
                <td class="text-center">${numero(m.stock_total)}</td>
                <td class="text-end text-nowrap">${m.costo_referencia === null ? '<span class="text-muted">Sin costo</span>' : moneda(m.costo_referencia)}</td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-comparar="${escapar(m.producto_id)}" title="Comparar proveedores"><i class="bi bi-bar-chart"></i></button>
                    <button type="button" class="btn btn-sm ${agregado ? 'btn-success' : 'btn-outline-primary'}" data-agregar="${escapar(m.variante_id)}" ${agregado ? 'disabled' : ''} title="${agregado ? 'Variante agregada' : 'Agregar variante'}"><i class="bi ${agregado ? 'bi-check-lg' : 'bi-plus-lg'}"></i></button>
                </td>
            </tr>`;
        }).join('');
    }

    function agregarMercancia(id) {
        if (detalles.some(d => Number(d.variante_id) === Number(id))) return;
        if (detalles.length >= 500) return mostrarError('errorMercanciaCompra', 'No puedes agregar más de 500 variantes.');

        const m = mercancia.find(v => Number(v.variante_id) === Number(id));
        if (!m) return;

        const tasaGeneral = tasas.find(t => Number(t.porcentaje) === 15);

        detalles.push({
            variante_id: Number(m.variante_id),
            producto_id: Number(m.producto_id),
            producto: m.producto,
            marca: m.marca,
            sku: m.sku,
            talla: m.talla,
            color: m.color,
            stock_sucursal: m.stock_sucursal,
            cantidad: '1',
            costo_unitario: String(m.costo_referencia ?? ''),
            descuento: '0.00',
            tasa_impuesto_id: tasaGeneral?.id ?? '',
            tasa_no_disponible: !tasaGeneral
        });

        limpiarError('errorMercanciaCompra');
        renderMercancia();
    }

    //comparacion de proveedores
    async function abrirComparador(id) {
        limpiarError('errorCompararCompra');
        $('nombreProductoCompararCompra').textContent = '';
        $('tablaCompararCompra').innerHTML = '<tr><td colspan="3" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Consultando proveedores...</td></tr>';
        cambiarModal(modalMercancia, modalComparar);

        try {
            const datos = await solicitar(ruta('comparar', id));
            $('nombreProductoCompararCompra').textContent = datos.producto.nombre;

            if (!datos.proveedores.length) {
                $('tablaCompararCompra').innerHTML = '<tr><td colspan="3" class="text-center py-4 text-muted">No hay proveedores disponibles.</td></tr>';
                return;
            }

            $('tablaCompararCompra').innerHTML = datos.proveedores.map(p => {
                const menor = datos.menor_costo !== null && p.costo_referencia !== null && Number(p.costo_referencia) === Number(datos.menor_costo);
                const actual = String(p.id) === $('compraProveedor').value;

                return `<tr>
                    <td><strong>${escapar(p.nombre)}</strong>${actual ? '<div><span class="badge text-bg-secondary">Proveedor seleccionado</span></div>' : ''}</td>
                    <td><div>${escapar(p.telefono || '—')}</div><small>${escapar(p.correo || '')}</small></td>
                    <td class="text-end text-nowrap">${p.costo_referencia === null ? 'Sin costo' : moneda(p.costo_referencia)}${menor ? '<div><span class="badge text-bg-success">Menor costo</span></div>' : ''}</td>
                </tr>`;
            }).join('');
        } catch (error) {
            mostrarError('errorCompararCompra', error);
            $('tablaCompararCompra').innerHTML = '<tr><td colspan="3" class="text-center py-4 text-danger">No se pudo realizar la comparación.</td></tr>';
        }
    }

    //calculos monetarios en centavos
    function centavos(valor) {
        const texto = String(valor ?? '').trim();
        if (!/^\d+(\.\d{1,2})?$/.test(texto)) return null;

        const [entero, decimal = ''] = texto.split('.');
        return BigInt(entero) * 100n + BigInt(decimal.padEnd(2, '0'));
    }

    function desdeCentavos(valor) {
        return moneda(Number(valor) / 100);
    }

    function calcularLinea(d) {
        const cantidad = /^\d+$/.test(String(d.cantidad)) ? BigInt(d.cantidad) : 0n;
        const costo = centavos(d.costo_unitario), descuento = centavos(d.descuento);
        const tasaRegistro = tasas.find(t => String(t.id) === String(d.tasa_impuesto_id));
        const tasa = d.tasa_impuesto_id === '' ? 0n : centavos(tasaRegistro?.porcentaje);
        const maxDetalle = 9999999999n, maxImporte = 99999999999999n;

        const valido = cantidad > 0n && cantidad <= 1000000n && costo !== null && costo > 0n && costo <= maxDetalle && descuento !== null && descuento <= maxDetalle && tasa !== null && tasa <= 10000n && !d.tasa_no_disponible;
        const bruto = cantidad * (costo ?? 0n), rebaja = descuento ?? 0n;
        const base = bruto >= rebaja ? bruto - rebaja : 0n;
        const impuesto = (base * (tasa ?? 0n) + 5000n) / 10000n;
        const total = base + impuesto;

        return {cantidad, bruto, descuento: rebaja, base, impuesto, total, valido: valido && rebaja <= bruto && bruto <= maxImporte && total <= maxImporte};
    }

    function recalcularResumen() {
        const resumen = {cantidad: 0n, bruto: 0n, descuento: 0n, base: 0n, impuesto: 0n, total: 0n, valido: detalles.length > 0};

        detalles.forEach(d => {
            const linea = calcularLinea(d);
            const total = $(`totalDetalleCompra-${d.variante_id}`);

            if (total) {
                total.textContent = linea.valido ? desdeCentavos(linea.total) : 'Revisar';
                total.classList.toggle('text-danger', !linea.valido);
            }

            if (!linea.valido) resumen.valido = false;
            Object.keys(resumen).filter(k => k !== 'valido').forEach(k => resumen[k] += linea[k]);
        });

        $('compraSubtotal').textContent = desdeCentavos(resumen.bruto);
        $('compraDescuento').textContent = '− ' + desdeCentavos(resumen.descuento);
        $('compraBaseImponible').textContent = desdeCentavos(resumen.base);
        $('compraImpuesto').textContent = desdeCentavos(resumen.impuesto);
        $('compraTotal').textContent = desdeCentavos(resumen.total);
        $('contadorVariantesCompra').textContent = `${numero(detalles.length)} variantes seleccionadas`;
        $('contadorUnidadesCompra').textContent = `${numero(resumen.cantidad)} unidades`;

        if (resumen.total <= 0n || [resumen.bruto, resumen.descuento, resumen.impuesto, resumen.total].some(v => v > 99999999999999n)) resumen.valido = false;

        return resumen;
    }

    //renderizado de los detalles seleccionados
    function opcionesImpuesto(d) {
        let html = '<option value=""' + (d.tasa_no_disponible ? ' disabled selected' : '') + '>' + (d.tasa_no_disponible ? 'Seleccionar tasa' : 'Sin impuesto') + '</option>';

        if (d.tasa_no_disponible) html += '<option value="SIN_IMPUESTO">Sin impuesto</option>';

        html += tasas.map(t => `<option value="${escapar(t.id)}" ${!d.tasa_no_disponible && String(d.tasa_impuesto_id) === String(t.id) ? 'selected' : ''}>${escapar(t.porcentaje)}%</option>`).join('');
        return html;
    }

    function renderDetalles() {
        eliminarTooltips($('detallesCompra'));
        if (!detalles.length) {
            $('detallesCompra').innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Todavía no has agregado mercancía.</td></tr>';
        } else {
            $('detallesCompra').innerHTML = detalles.map(d => `
                <tr data-variante="${escapar(d.variante_id)}">
                    <td><strong>${escapar(d.producto)}</strong><div class="small text-muted">${escapar(d.sku)} · ${escapar(d.talla)} · ${escapar(d.color)}</div></td>
                    <td class="text-center">${etiquetaStock(d.stock_sucursal)}</td>
                    <td><input type="number" class="form-control form-control-sm" data-campo="cantidad" min="1" max="1000000" step="1" size="6" value="${escapar(d.cantidad)}" aria-label="Cantidad"></td>
                    <td><input type="number" class="form-control form-control-sm" data-campo="costo_unitario" min="0.01" max="99999999.99" step="0.01" value="${escapar(d.costo_unitario)}" aria-label="Costo unitario"></td>
                    <td><input type="number" class="form-control form-control-sm" data-campo="descuento" min="0" max="99999999.99" step="0.01" value="${escapar(d.descuento)}" aria-label="Descuento"></td>
                    <td><select class="form-select form-select-sm" data-campo="tasa_impuesto_id" aria-label="Impuesto">${opcionesImpuesto(d)}</select></td>
                    <td class="text-end fw-semibold text-nowrap" id="totalDetalleCompra-${escapar(d.variante_id)}">L 0.00</td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger" data-quitar="${escapar(d.variante_id)}" title="Quitar variante"><i class="bi bi-trash"></i></button></td>
                </tr>
            `).join('');
        }

        recalcularResumen();
        actualizarBotonesFormulario();
    }

    function modificarDetalle(evento) {
        const campo = evento.target.dataset.campo;
        const fila = evento.target.closest('[data-variante]');
        if (!campo || !fila) return;

        const d = detalles.find(v => Number(v.variante_id) === Number(fila.dataset.variante));
        if (!d) return;

        d[campo] = evento.target.value;

        if (campo === 'tasa_impuesto_id') {
            if (d[campo] === 'SIN_IMPUESTO') d[campo] = '';
            d.tasa_no_disponible = false;
            renderDetalles();
        } else {
            recalcularResumen();
        }
    }

    //validacion y guardado
    function obtenerDatosFormulario() {
        if (!$('compraProveedor').value) throw new Error('Debes seleccionar un proveedor.');
        if (!$('compraTienda').value) throw new Error('Debes seleccionar una sucursal.');
        if (!$('compraFactura').value.trim()) throw new Error('Debes ingresar el número de factura.');
        if (!$('compraFecha').value) throw new Error('Debes seleccionar la fecha de compra.');
        if ($('compraFecha').value > catalogos.fecha_actual) throw new Error('La fecha de compra no puede ser futura.');
        if (!detalles.length) throw new Error('Debes agregar al menos una variante.');

        for (const d of detalles) {
            if (!calcularLinea(d).valido) {
                throw new Error(`Revisa la cantidad, costo, descuento e impuesto de la variante ${d.sku}.`);
            }
        }

        if (!recalcularResumen().valido) throw new Error('El total de la compra no es válido.');

        return {
            proveedor_id: Number($('compraProveedor').value),
            tienda_id: Number($('compraTienda').value),
            numero_factura_proveedor: $('compraFactura').value.trim(),
            fecha_compra: $('compraFecha').value,
            observaciones: $('compraObservaciones').value.trim() || null,
            detalles: detalles.map(d => ({
                variante_id: Number(d.variante_id),
                cantidad: Number(d.cantidad),
                costo_unitario: d.costo_unitario,
                descuento: d.descuento,
                tasa_impuesto_id: d.tasa_impuesto_id === '' ? null : Number(d.tasa_impuesto_id)
            }))
        };
    }

    async function guardarCompra(evento) {
        evento.preventDefault();
        if (guardando || cargandoTasas || cargandoStock) return;

        limpiarError('errorModalCompra');

        try {
            const datos = obtenerDatosFormulario(), id = $('compraId').value;
            const boton = $('btnGuardarCompra');

            guardando = true;
            $('formCompra').querySelectorAll('input, select, textarea, button').forEach(e => e.disabled = true);
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

            const respuesta = await solicitar(id ? ruta('update', id) : app.dataset.store, id ? 'PUT' : 'POST', datos);

            guardando = false;
            modalCompra.hide();

            const actualizado = await cargarCompras(id ? paginaActual : 1);
            avisar(actualizado ? respuesta.mensaje : `${respuesta.mensaje} No se pudo actualizar el listado; utiliza el botón Actualizar.`, actualizado ? 'success' : 'warning', true);
        } catch (error) {
            mostrarError('errorModalCompra', error);
        } finally {
            guardando = false;
            $('formCompra').querySelectorAll('input, select, textarea, button').forEach(e => e.disabled = false);
            $('btnGuardarCompra').innerHTML = $('compraId').value ? '<i class="bi bi-floppy me-1"></i>Guardar cambios' : '<i class="bi bi-floppy me-1"></i>Guardar borrador';
            actualizarBotonesFormulario();
        }
    }

        //consulta de detalles de compras
    function renderDetalleCompra(c) {
        const filas = c.detalles.map(d => `
            <tr>
                <td><strong>${escapar(d.variante?.producto?.nombre || 'Producto')}</strong><div class="small text-muted">${escapar(d.variante?.sku)} · ${escapar(d.variante?.talla?.nombre)} · ${escapar(d.variante?.color?.nombre)}</div></td>
                <td class="text-center">${numero(d.cantidad)}</td>
                <td class="text-end text-nowrap">${moneda(d.costo_unitario)}</td>
                <td class="text-end text-nowrap">${moneda(d.subtotal)}</td>
                <td class="text-end text-nowrap">${moneda(d.descuento)}</td>
                <td class="text-end text-nowrap">${moneda(d.base_imponible)}</td>
                <td class="text-end text-nowrap">${moneda(d.impuesto)}<div class="small text-muted">${escapar(d.tasa_impuesto)}%</div></td>
                <td class="text-end fw-semibold text-nowrap">${moneda(d.total)}</td>
            </tr>
        `).join('');

        $('subtituloDetalleCompra').textContent = c.numero_factura_proveedor;
        $('contenidoDetalleCompra').innerHTML = `
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div><h5 class="mb-1">Factura ${escapar(c.numero_factura_proveedor)}</h5><small class="text-muted">Compra #${escapar(c.id)}</small></div>
                <div>${etiquetaEstado(c.estado_visible)} ${etiquetaPago(c.estado_pago)} ${c.historica ? '<span class="badge text-bg-info">Histórica simulada</span>' : ''}</div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Proveedor</small><div class="fw-semibold">${escapar(c.proveedor?.nombre || '—')}</div><small class="text-muted">RTN: ${escapar(c.proveedor?.rtn || '—')}</small></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Sucursal receptora</small><div class="fw-semibold">${escapar(c.tienda?.nombre || '—')}</div></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Fecha de compra</small><div class="fw-semibold">${fecha(c.fecha_compra)}</div></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Registrado por</small><div class="fw-semibold">${escapar(c.usuario?.name || '—')}</div></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Método de pago</small><div class="fw-semibold">${escapar(c.metodo_pago?.nombre || 'Sin registrar')}</div></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Referencia de pago</small><div class="fw-semibold text-break">${escapar(c.referencia_pago || 'Sin registrar')}</div></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Fecha de pago</small><div class="fw-semibold">${fecha(c.fecha_pago)}</div></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Fecha de recepción</small><div class="fw-semibold">${fecha(c.fecha_recepcion)}</div></div></div>
                <div class="col-12 col-md-6 col-lg-4"><div class="border rounded-3 p-3 h-100"><small class="text-muted">Recibido por</small><div class="fw-semibold">${escapar(c.receptor?.name || 'Pendiente')}</div></div></div>
            </div>

            <h6 class="fw-bold mb-3"><i class="bi bi-box-seam me-2"></i>Mercancía registrada</h6>
            <div class="table-responsive border rounded-3">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Producto / Variante</th><th>Cantidad</th><th>Costo unitario</th><th>Subtotal</th><th>Descuento</th><th>Base imponible</th><th>Impuesto</th><th>Total</th></tr></thead>
                    <tbody>${filas || '<tr><td colspan="8" class="text-center py-4">No hay detalles registrados.</td></tr>'}</tbody>
                </table>
            </div>
            <div class="small text-muted mt-2">${numero(c.detalles.length)} variantes · ${numero(c.unidades)} unidades</div>

            <div class="row g-3 mt-3">
                <div class="col-12 col-lg-6">
                    <h6 class="fw-bold">Observaciones</h6>
                    <div class="border rounded-3 p-3 text-break">${escapar(c.observaciones || 'Sin observaciones.').replace(/\\n/g, '<br>')}</div>
                    ${c.historica ? '<div class="alert alert-info small mt-3">Compra histórica simulada. No representa una nueva entrada de inventario.</div>' : ''}
                    ${c.estado_visible === 'ANULADA' ? '<div class="alert alert-danger small mt-3">Esta compra está anulada y no admite modificaciones.</div>' : ''}
                </div>
                <div class="col-12 col-lg-6">
                    <div class="bg-light border rounded-3 p-3">
                        <h6 class="fw-bold mb-3">Resumen de importes</h6>
                        <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong>${moneda(c.subtotal)}</strong></div>
                        <div class="d-flex justify-content-between mb-2"><span>Descuentos</span><strong class="text-success">− ${moneda(c.descuento)}</strong></div>
                        <div class="d-flex justify-content-between mb-2"><span>Base imponible</span><strong>${moneda(c.base_imponible)}</strong></div>
                        <div class="d-flex justify-content-between mb-2"><span>Impuestos</span><strong>${moneda(c.impuesto)}</strong></div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center"><strong>Total</strong><h4 class="mb-0">${moneda(c.total)}</h4></div>
                    </div>
                </div>
            </div>
        `;

        $('btnEditarDesdeDetalle').classList.toggle('d-none', !c.editable);
        $('btnAnularDesdeDetalle').classList.toggle('d-none', !c.editable);
        $('btnPagarDesdeDetalle').classList.toggle('d-none', !c.editable || c.historica);

    }

    async function abrirDetalleCompra(id) {
        const solicitud = ++secuenciaDetalle;
        compraConsultada = null;
        limpiarError('errorDetalleCompra');

        $('subtituloDetalleCompra').textContent = '';
        $('btnEditarDesdeDetalle').classList.add('d-none');
        $('btnAnularDesdeDetalle').classList.add('d-none');
        $('btnPagarDesdeDetalle').classList.add('d-none');
        $('contenidoDetalleCompra').innerHTML = '<div class="text-center py-5"><span class="spinner-border spinner-border-sm me-2"></span>Consultando compra...</div>';
        modalDetalle.show();

        try {
            const datos = await solicitar(ruta('show', id));
            if (solicitud !== secuenciaDetalle) return;

            compraConsultada = datos.compra;
            renderDetalleCompra(compraConsultada);
        } catch (error) {
            if (solicitud !== secuenciaDetalle) return;

            $('contenidoDetalleCompra').innerHTML = '';
            mostrarError('errorDetalleCompra', error);
        }
    }

    //anulacion de compras
    async function abrirAnulacionCompra(id, desdeDetalle = false) {
        if (anulando) return;

        try {
            const datos = await solicitar(ruta('show', id));
            const compra = datos.compra;

            if (!compra.editable) throw new Error('Esta compra ya no puede anularse.');

            compraAnular = compra;
            volverDetalle = desdeDetalle;
            $('formAnularCompra').reset();
            limpiarError('errorAnularCompra');

            $('resumenAnularCompra').innerHTML = `
                <div class="fw-semibold mb-2">${escapar(compra.numero_factura_proveedor)}</div>
                <div class="small text-muted">${escapar(compra.proveedor?.nombre)}</div>
                <div class="small text-muted">${escapar(compra.tienda?.nombre)}</div>
                <hr>
                <div class="d-flex justify-content-between"><span>Total de compra</span><strong>${moneda(compra.total)}</strong></div>
            `;

            if (desdeDetalle) cambiarModal(modalDetalle, modalAnular);
            else modalAnular.show();
        } catch (error) {
            if (desdeDetalle) mostrarError('errorDetalleCompra', error);
            else avisar(error.message, 'danger', true);
        }
    }

    async function confirmarAnulacionCompra(evento) {
        evento.preventDefault();
        if (anulando || !compraAnular) return;

        limpiarError('errorAnularCompra');

        const motivo = $('motivoAnularCompra').value.trim();

        if (!motivo) {
            mostrarError('errorAnularCompra', 'Debes indicar el motivo de anulación.');
            $('motivoAnularCompra').focus();
            return;
        }

        try {
            anulando = true;
            $('formAnularCompra').querySelectorAll('button, textarea').forEach(e => e.disabled = true);
            $('btnConfirmarAnularCompra').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Anulando...';

            const respuesta = await solicitar(ruta('anular', compraAnular.id), 'PATCH', {motivo});
            volverDetalle = false;
            anulando = false;
            modalAnular.hide();

            const actualizado = await cargarCompras(paginaActual);
            avisar(actualizado ? respuesta.mensaje : `${respuesta.mensaje} Actualiza el listado para consultar los cambios.`, actualizado ? 'success' : 'warning', true);
        } catch (error) {
            mostrarError('errorAnularCompra', error);
        } finally {
            anulando = false;
            $('formAnularCompra').querySelectorAll('button, textarea').forEach(e => e.disabled = false);
            $('btnConfirmarAnularCompra').innerHTML = '<i class="bi bi-x-circle me-1"></i>Confirmar anulación';
        }
    }

    //eventos de detalles y anulacion
    $('modalDetalleCompra').addEventListener('hidden.bs.modal', () => {
        secuenciaDetalle++;
    });

    $('btnEditarDesdeDetalle').addEventListener('click', () => {
        if (!compraConsultada?.editable || navegando) return;

        const id = compraConsultada.id;
        $('modalDetalleCompra').addEventListener('hidden.bs.modal', () => abrirEdicion(id), {once: true});
        modalDetalle.hide();
    });

    $('btnAnularDesdeDetalle').addEventListener('click', () => {
        if (compraConsultada?.editable) abrirAnulacionCompra(compraConsultada.id, true);
    });

    $('modalAnularCompra').addEventListener('hide.bs.modal', evento => {
        if (anulando) evento.preventDefault();
    });

    $('modalAnularCompra').addEventListener('shown.bs.modal', () => {
        $('motivoAnularCompra').focus();
    });

    $('modalAnularCompra').addEventListener('hidden.bs.modal', () => {
        const regresar = volverDetalle, id = compraAnular?.id;
        volverDetalle = false;
        compraAnular = null;

        if (regresar && id) abrirDetalleCompra(id);
    });

    $('formAnularCompra').addEventListener('submit', confirmarAnulacionCompra);


        //pagos a proveedores
    function obtenerMetodoPagoCompra() {
        return catalogos.metodos_pago.find(m => String(m.id) === $('pagoCompraMetodo').value);
    }

    function esTransferenciaCompra() {
        return normalizar(obtenerMetodoPagoCompra()?.nombre).includes('transferencia');
    }

    function esTarjetaCompra() {
        return normalizar(obtenerMetodoPagoCompra()?.nombre).includes('tarjeta');
    }

    function obtenerCuentaPago() {
        return cuentasPago.find(c => String(c.id) === $('pagoCompraCuenta').value);
    }

    function limpiarReferenciaCompra() {
        secuenciaReferencia++;
        $('pagoCompraReferencia').value = '';
        $('avisoReferenciaCompra').classList.add('d-none');
        $('avisoReferenciaCompra').textContent = '';
    }

    function actualizarFormularioPago() {
        const cuenta = obtenerCuentaPago(), metodo = obtenerMetodoPagoCompra();
        const saldo = centavos(cuenta?.saldo || '0.00') ?? 0n;
        const total = centavos(compraPagar?.total || '0.00') ?? 0n;
        const suficientes = Boolean(cuenta) && saldo >= total && total > 0n;
        const transferencia = esTransferenciaCompra(), tarjeta = esTarjetaCompra();
        const datosPago = transferencia ? Boolean($('pagoCompraReferencia').value.trim()) : tarjeta ? Boolean($('pagoCompraTarjeta').value) : false;
        const ocupado = procesandoPago || generandoReferencia || cargandoPago;

        $('pagoCompraSaldo').textContent = cuenta ? desdeCentavos(saldo) : '—';
        $('pagoCompraImporte').textContent = desdeCentavos(total);
        $('pagoCompraSaldoPosterior').textContent = suficientes ? desdeCentavos(saldo - total) : '—';
        $('avisoFondosCompra').classList.toggle('d-none', !cuenta || suficientes);
        $('seccionTransferenciaCompra').classList.toggle('d-none', !transferencia);
        $('seccionTarjetaCompra').classList.toggle('d-none', !tarjeta);
        $('btnGenerarReferenciaCompra').disabled = !suficientes || !transferencia || ocupado;
        $('btnConfirmarPagoCompra').disabled = !compraPagar || !cuenta || !metodo || !suficientes || !datosPago || !$('confirmacionPagoCompra').checked || ocupado;
    }

    async function abrirPagoCompra(id, desdeDetalle = false) {
        if (procesandoPago || cargandoPago || navegando) return;

        const solicitud = ++secuenciaPago;
        cargandoPago = true;

        try {
            const [datosCompra, datosCuentas] = await Promise.all([
                solicitar(ruta('show', id)),
                solicitar(app.dataset.cuentasBancarias)
            ]);

            if (solicitud !== secuenciaPago) return;
            if (desdeDetalle && !$('modalDetalleCompra').classList.contains('show')) return;

            const compra = datosCompra.compra;
            if (!compra.editable || compra.historica) throw new Error('Esta compra no se encuentra disponible para pago.');

            compraPagar = compra;
            cuentasPago = datosCuentas.cuentas;
            regresoPagoDetalle = desdeDetalle;

            $('formPagarCompra').reset();
            limpiarError('errorPagarCompra');
            limpiarReferenciaCompra();

            $('resumenPagarCompra').innerHTML = `
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h6 class="fw-bold mb-1">Factura ${escapar(compra.numero_factura_proveedor)}</h6>
                        <div class="small text-muted">${escapar(compra.proveedor?.nombre)}</div>
                        <div class="small text-muted">${escapar(compra.tienda?.nombre)}</div>
                    </div>
                    ${etiquetaEstado(compra.estado_visible)}
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center"><strong>Total a pagar</strong><h4 class="mb-0">${moneda(compra.total)}</h4></div>
            `;

            $('pagoCompraCuenta').innerHTML = '<option value="">Seleccionar cuenta bancaria</option>' + cuentasPago.map(c => `<option value="${escapar(c.id)}">${escapar(c.nombre)} - ${escapar(c.banco)}</option>`).join('');

            llenarSelect('pagoCompraMetodo', catalogos.metodos_pago, 'Seleccionar método de pago');

            if (cuentasPago.length === 1) $('pagoCompraCuenta').value = cuentasPago[0].id;

            cargandoPago = false;
            actualizarFormularioPago();

            if (desdeDetalle) cambiarModal(modalDetalle, modalPagar);
            else modalPagar.show();
        } catch (error) {
            if (desdeDetalle) mostrarError('errorDetalleCompra', error);
            else avisar(error.message, 'danger', true);
        } finally {
            cargandoPago = false;
            actualizarFormularioPago();
        }
    }

    async function generarReferenciaCompra() {
        const cuenta = obtenerCuentaPago();
        if (!compraPagar || !cuenta || !esTransferenciaCompra() || generandoReferencia || procesandoPago) return;

        const solicitud = ++secuenciaReferencia, compraId = compraPagar.id, cuentaId = cuenta.id;
        generandoReferencia = true;
        limpiarError('errorPagarCompra');
        actualizarFormularioPago();
        $('btnGenerarReferenciaCompra').innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generando...';

        try {
            const datos = await solicitar(ruta('generarTransferencia', compraId), 'POST', {cuenta_bancaria_id: cuentaId});

            if (solicitud !== secuenciaReferencia || compraPagar?.id !== compraId || String(obtenerCuentaPago()?.id) !== String(cuentaId) || !esTransferenciaCompra()) return;

            $('pagoCompraReferencia').value = datos.transferencia.referencia;
            $('avisoReferenciaCompra').textContent = 'Referencia bancaria generada correctamente.';
            $('avisoReferenciaCompra').classList.remove('d-none');
            $('confirmacionPagoCompra').checked = false;
        } catch (error) {
            if (solicitud === secuenciaReferencia) mostrarError('errorPagarCompra', error);
        } finally {
            generandoReferencia = false;
            $('btnGenerarReferenciaCompra').innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Generar referencia';
            actualizarFormularioPago();
        }
    }

    async function confirmarPagoCompra(evento) {
        evento.preventDefault();
        console.log('Confirmando pago', {compra: compraPagar?.id, procesandoPago, generandoReferencia, cargandoPago});

        if (!compraPagar || procesandoPago || generandoReferencia || cargandoPago) return;

        if (!$('confirmacionPagoCompra').checked) {
            mostrarError('errorPagarCompra', 'Debes confirmar los datos del pago.');
            return;
        }
        limpiarError('errorPagarCompra');

        const datos = {
            cuenta_bancaria_id: Number($('pagoCompraCuenta').value),
            metodo_pago_id: Number($('pagoCompraMetodo').value),
            referencia: esTransferenciaCompra() ? $('pagoCompraReferencia').value.trim() : null,
            tarjeta: esTarjetaCompra() ? $('pagoCompraTarjeta').value : null
        };

        try {
            procesandoPago = true;
            $('formPagarCompra').querySelectorAll('input, select, button').forEach(e => e.disabled = true);
            $('btnConfirmarPagoCompra').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando pago...';

            const respuesta = await solicitar(ruta('pagar', compraPagar.id), 'POST', datos);

            regresoPagoDetalle = false;
            procesandoPago = false;
            modalPagar.hide();

            const actualizado = await cargarCompras(paginaActual);
            avisar(`Pago realizado correctamente. Saldo disponible: ${moneda(respuesta.saldo_disponible)}.${actualizado ? '' : ' Actualiza el listado para consultar los cambios.'}`, actualizado ? 'success' : 'warning', true);
        } catch (error) {
            mostrarError('errorPagarCompra', error);
            $('confirmacionPagoCompra').checked = false;
        } finally {
            procesandoPago = false;
            $('formPagarCompra').querySelectorAll('input, select, button').forEach(e => e.disabled = false);
            $('btnConfirmarPagoCompra').innerHTML = '<i class="bi bi-shield-check me-1"></i>Confirmar pago';
            actualizarFormularioPago();
        }
    }

    //eventos del formulario de pago
    $('pagoCompraCuenta').addEventListener('change', () => {
        limpiarReferenciaCompra();
        $('confirmacionPagoCompra').checked = false;
        actualizarFormularioPago();
    });

    $('pagoCompraMetodo').addEventListener('change', () => {
        limpiarReferenciaCompra();
        $('pagoCompraTarjeta').value = '';
        $('confirmacionPagoCompra').checked = false;
        actualizarFormularioPago();
    });

    $('pagoCompraReferencia').addEventListener('input', () => {
        secuenciaReferencia++;
        $('avisoReferenciaCompra').classList.add('d-none');
        $('confirmacionPagoCompra').checked = false;
        actualizarFormularioPago();
    });

    $('pagoCompraTarjeta').addEventListener('change', () => {
        $('confirmacionPagoCompra').checked = false;
        actualizarFormularioPago();
    });

    $('confirmacionPagoCompra').addEventListener('change', actualizarFormularioPago);
    $('btnGenerarReferenciaCompra').addEventListener('click', generarReferenciaCompra);
    $('formPagarCompra').addEventListener('submit', confirmarPagoCompra);

    $('btnPagarDesdeDetalle').addEventListener('click', () => {
        if (compraConsultada?.editable && !compraConsultada.historica) abrirPagoCompra(compraConsultada.id, true);
    });

    $('modalPagarCompra').addEventListener('hide.bs.modal', evento => {
        if (procesandoPago) evento.preventDefault();
    });

    $('modalPagarCompra').addEventListener('hidden.bs.modal', () => {
        const regresar = regresoPagoDetalle, id = compraPagar?.id;

        secuenciaPago++;
        secuenciaReferencia++;
        regresoPagoDetalle = false;
        compraPagar = null;

        if (regresar && id) abrirDetalleCompra(id);
    });

        //recepcion de mercancia
    async function abrirRecepcionCompra(id) {
        if (recibiendo || cargandoRecepcion) return;
        cargandoRecepcion = true;

        try {
            const datos = await solicitar(ruta('show', id));
            const c = datos.compra;

            if (!c.puede_recibirse || c.historica) throw new Error('Esta compra no se encuentra disponible para recepción.');

            compraRecibir = c;
            limpiarError('errorRecibirCompra');
            $('confirmacionRecibirCompra').checked = false;
            $('btnConfirmarRecibirCompra').disabled = true;

            $('resumenRecibirCompra').innerHTML = `
                <div class="border rounded-3 p-3 mb-3">
                    <h6 class="fw-bold">Factura ${escapar(c.numero_factura_proveedor)}</h6>
                    <div class="text-muted small">${escapar(c.proveedor?.nombre)}</div>
                    <div class="text-muted small">${escapar(c.tienda?.nombre)}</div>
                    <hr>
                    <div class="d-flex justify-content-between"><span>Total pagado</span><strong>${moneda(c.total)}</strong></div>
                </div>
                <h6 class="fw-bold">Mercancía por recibir</h6>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Producto / Variante</th><th class="text-end">Cantidad</th></tr></thead>
                        <tbody>${c.detalles.map(d => `<tr><td><strong>${escapar(d.variante?.producto?.nombre)}</strong><div class="small text-muted">${escapar(d.variante?.sku)} · ${escapar(d.variante?.talla?.nombre)} · ${escapar(d.variante?.color?.nombre)}</div></td><td class="text-end">${numero(d.cantidad)}</td></tr>`).join('')}</tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between"><strong>Total de unidades</strong><strong>${numero(c.unidades)}</strong></div>
            `;

            modalRecibir.show();
        } catch (error) {
            avisar(error.message, 'danger', true);
        } finally {
            cargandoRecepcion = false;
        }
    }

    $('confirmacionRecibirCompra').addEventListener('change', () => {
        $('btnConfirmarRecibirCompra').disabled = !$('confirmacionRecibirCompra').checked || recibiendo;
    });

    $('modalRecibirCompra').addEventListener('hide.bs.modal', evento => {
        if (recibiendo) evento.preventDefault();
    });

    $('formRecibirCompra').addEventListener('submit', async evento => {
        evento.preventDefault();
        if (!compraRecibir || recibiendo || !$('confirmacionRecibirCompra').checked) return;

        limpiarError('errorRecibirCompra');
        recibiendo = true;
        $('formRecibirCompra').querySelectorAll('button, input').forEach(e => e.disabled = true);
        $('btnConfirmarRecibirCompra').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Recibiendo mercancía...';

        try {
            const respuesta = await solicitar(ruta('recibir', compraRecibir.id), 'POST', {});
            recibiendo = false;
            modalRecibir.hide();

            const actualizado = await cargarCompras(paginaActual);
            avisar(respuesta.mensaje + (actualizado ? '' : ' Actualiza el listado.'), actualizado ? 'success' : 'warning', true);
        } catch (error) {
            mostrarError('errorRecibirCompra', error);
            $('confirmacionRecibirCompra').checked = false;
        } finally {
            recibiendo = false;
            $('formRecibirCompra').querySelectorAll('button, input').forEach(e => e.disabled = false);
            $('btnConfirmarRecibirCompra').innerHTML = '<i class="bi bi-box-seam me-1"></i>Confirmar recepción';
            $('btnConfirmarRecibirCompra').disabled = !$('confirmacionRecibirCompra').checked;
        }
    });


    //eventos del listado
    $('buscarCompras').addEventListener('input', () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => cargarCompras(1), 350);
    });

    Object.values(filtros).forEach(id => $(id).addEventListener('change', () => cargarCompras(1)));
    $('btnComprasAnterior').addEventListener('click', () => cargarCompras(paginaActual - 1));
    $('btnComprasSiguiente').addEventListener('click', () => cargarCompras(paginaActual + 1));

    $('btnLimpiarCompras').addEventListener('click', () => {
        clearTimeout(temporizador);
        $('buscarCompras').value = '';
        Object.values(filtros).forEach(id => $(id).value = '');
        cargarCompras(1);
    });

    $('btnActualizarCompras').addEventListener('click', async () => {
        try {
            await cargarCatalogos();
            await cargarCompras(paginaActual);
        } catch (error) {
            avisar(error.message);
        }
    });

    $('tablaCompras').addEventListener('click', evento => {
        const ver = evento.target.closest('button[data-ver-compra]'), editar = evento.target.closest('button[data-editar]'), anular = evento.target.closest('button[data-anular-compra]'), pagar = evento.target.closest('button[data-pagar-compra]'), recibir = evento.target.closest('button[data-recibir-compra]'), descargar = evento.target.closest('button[data-descargar-compra]');

        if (ver) abrirDetalleCompra(ver.dataset.verCompra);
        else if (editar) abrirEdicion(editar.dataset.editar);
        else if (anular) abrirAnulacionCompra(anular.dataset.anularCompra);
        else if (pagar) abrirPagoCompra(pagar.dataset.pagarCompra);
        else if (recibir) abrirRecepcionCompra(recibir.dataset.recibirCompra);
        else if (descargar) window.open(ruta('comprobante', descargar.dataset.descargarCompra), '_blank', 'noopener');
    });

    //eventos de los modales
    $('btnNuevaCompra').addEventListener('click', abrirNuevaCompra);
    $('btnAgregarMercancia').addEventListener('click', abrirMercancia);
    $('buscarMercanciaCompra').addEventListener('input', renderMercancia);
    $('filtroMarcaMercancia').addEventListener('change', renderMercancia);
    $('filtroStockMercancia').addEventListener('change', renderMercancia);

    $('tablaMercanciaCompra').addEventListener('click', evento => {
        const agregar = evento.target.closest('button[data-agregar]'), comparar = evento.target.closest('button[data-comparar]');

        if (agregar) {
            agregarMercancia(agregar.dataset.agregar);
        } else if (comparar) {
            abrirComparador(comparar.dataset.comparar);
        }
    });

    $('detallesCompra').addEventListener('input', evento => {
        if (evento.target.tagName === 'INPUT') modificarDetalle(evento);
    });

    $('detallesCompra').addEventListener('change', evento => {
        if (evento.target.tagName === 'SELECT') modificarDetalle(evento);
    });

    $('detallesCompra').addEventListener('click', evento => {
        const boton = evento.target.closest('[data-quitar]');
        if (!boton) return;

        detalles = detalles.filter(d => Number(d.variante_id) !== Number(boton.dataset.quitar));
        renderDetalles();
    });

    $('formCompra').addEventListener('submit', guardarCompra);

    //inicializacion
    async function iniciar() {
        try {
            await cargarCatalogos();
            await cargarCompras();
        } catch (error) {
            avisar(error.message);
            $('tablaCompras').innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">No se pudo iniciar el módulo de compras.</td></tr>';
        }
    }

    //actualizacion automatica de tooltips
    const observadorTooltips = new MutationObserver(registros => {
        registros.forEach(registro => {
            registro.removedNodes.forEach(nodo => {
                if (nodo.nodeType !== 1) return;
                bootstrap.Tooltip.getInstance(nodo)?.dispose();
                eliminarTooltips(nodo);
            });
        });

        inicializarTooltips();
    });

    observadorTooltips.observe(app, {childList: true, subtree: true});

    app.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('hide.bs.modal', () => {
            modal.querySelectorAll('button').forEach(boton => bootstrap.Tooltip.getInstance(boton)?.hide());
        });
    });

    inicializarTooltips();
    iniciar();
});