document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appInventarios');
    if (!app) return;

    const $ = id => document.getElementById(id);
    const base = app.dataset.base;
    const formato = n => Number(n || 0).toLocaleString('es-HN');
    const normalizar = valor => String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const escapar = valor => String(valor ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
    const activo = valor => valor === true || Number(valor) === 1;

    let variantes = [], tiendas = [], stockMinimo = 3;
    let pagina = 1;
    const porPagina = 20;

    //consultas al servidor
    async function consultar(url, opciones = {}) {
        const respuesta = await fetch(url, { credentials: 'same-origin', ...opciones, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': app.dataset.csrf, ...opciones.headers } });
        const datos = await respuesta.json();
        if (!respuesta.ok) throw new Error(Object.values(datos.errors || {}).flat()[0] || datos.mensaje || datos.message || 'No se pudo completar la operación.');
        return datos;
    }

    function avisar(mensaje, tipo = 'success') {
        const aviso = $('avisoInventarios');
        aviso.className = `alert alert-${tipo}`;
        aviso.textContent = mensaje;
    }

    //cargar inventario
    async function cargarInventario() {
        $('btnActualizarInventario').disabled = true;
        try {
            const datos = await consultar(app.dataset.listado);
            variantes = datos.variantes;
            tiendas = datos.tiendas;
            stockMinimo = Number(datos.stock_minimo);

            $('totalUnidades').textContent = formato(datos.stock_total);
            $('totalVariantes').textContent = formato(datos.total_variantes);
            $('totalSucursales').textContent = formato(tiendas.filter(t => activo(t.activa)).length);
            $('totalMovimientos').textContent = formato(datos.total_movimientos);
            $('umbralInventario').textContent = stockMinimo;

            cargarFiltros();
            cargarTiendasHistorial();
            renderizarDistribucion();
            renderizarInventario();
        } catch (error) {
            avisar(error.message, 'danger');
            $('tablaInventario').innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">No se pudo cargar el inventario.</td></tr>';
        } finally {
            $('btnActualizarInventario').disabled = false;
        }
    }

    //conservar filtros cuando se actualiza
    function cargarFiltros() {
        const tiendaAnterior = $('filtroTiendaInventario').value;
        const marcaAnterior = $('filtroMarcaInventario').value;
        $('filtroTiendaInventario').innerHTML = '<option value="">Todas las sucursales</option>' + tiendas.map(t => `<option value="${t.id}">${escapar(t.nombre)}${activo(t.activa) ? '' : ' (Inactiva)'}</option>`).join('');
        const marcas = [...new Set(variantes.map(v => v.producto?.marca?.nombre).filter(Boolean))].sort((a, b) => a.localeCompare(b));
        $('filtroMarcaInventario').innerHTML = '<option value="">Todas las marcas</option>' + marcas.map(m => `<option value="${escapar(m)}">${escapar(m)}</option>`).join('');
        $('filtroTiendaInventario').value = tiendaAnterior;
        $('filtroMarcaInventario').value = marcaAnterior;
    }

    //distribucion global
    function renderizarDistribucion() {
        const total = tiendas.reduce((suma, t) => suma + Number(t.stock_total), 0);

        $('distribucionInventario').innerHTML = tiendas.map(t => {
            const porcentaje = total > 0 ? Number(t.stock_total) / total * 100 : 0;
            return `<div class="mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                    <span class="fw-semibold">${escapar(t.nombre)} ${activo(t.activa) ? '' : '<span class="badge bg-secondary">Inactiva</span>'}</span>
                    <small>${formato(t.stock_total)} unidades · ${porcentaje.toFixed(1)}%</small>
                </div>
                <div class="progress" role="progressbar" aria-label="${escapar(t.nombre)}" aria-valuenow="${porcentaje}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-dark" style="width: ${porcentaje}%"></div>
                </div>
                <small class="text-muted">${formato(t.total_variantes)} variantes asignadas</small>
            </div>`;
        }).join('');
    }

    //existencias segun sucursal seleccionada
    function obtenerExistencias(variante, tiendaId) {
        if (!tiendaId) return { stock: Number(variante.stock_total), asignada: variante.inventarios.length > 0 };
        const registro = variante.inventarios.find(i => Number(i.tienda_id) === Number(tiendaId));
        return { stock: Number(registro?.stock ?? 0), asignada: !!registro };
    }

    function obtenerEstado(variante, existencias, tiendaId) {
        const tienda = tiendas.find(t => Number(t.id) === Number(tiendaId));
        if (!activo(variante.activo) || !activo(variante.producto?.activo) || (tienda && !activo(tienda.activa))) return 'inactivo';
        if (!existencias.asignada) return 'sin_asignar';
        if (existencias.stock === 0) return 'agotado';
        if (existencias.stock <= stockMinimo) return 'bajo';
        return 'disponible';
    }

    function etiquetaEstado(estado) {
        const estados = {
            disponible: ['success', 'Disponible'],
            bajo: ['warning text-dark', 'Stock bajo'],
            agotado: ['danger', 'Agotado'],
            sin_asignar: ['secondary', 'Sin asignar'],
            inactivo: ['secondary', 'Inactivo']
        };
        const [color, texto] = estados[estado];
        return `<span class="badge bg-${color}">${texto}</span>`;
    }

    //aplicar filtros
    function obtenerFiltrados() {
        const busqueda = normalizar($('buscarInventario').value);
        const tiendaId = $('filtroTiendaInventario').value;
        const estado = $('filtroStockInventario').value;
        const marca = $('filtroMarcaInventario').value;

        return variantes.map(v => {
            const existencias = obtenerExistencias(v, tiendaId);
            return { ...v, ...existencias, estado: obtenerEstado(v, existencias, tiendaId) };
        }).filter(v => {
            if (tiendaId && !v.asignada) return false;
            const texto = normalizar([v.producto?.nombre, v.producto?.marca?.nombre, v.sku, v.codigo_barras, v.talla?.nombre, v.color?.nombre].join(' '));
            if (busqueda && !texto.includes(busqueda)) return false;
            if (marca && v.producto?.marca?.nombre !== marca) return false;
            if (estado === 'critico') return ['bajo', 'agotado'].includes(v.estado);
            return !estado || v.estado === estado;
        });
    }

    //renderizar tabla paginada
    function renderizarInventario() {
        const filtrados = obtenerFiltrados();
        const paginas = Math.max(1, Math.ceil(filtrados.length / porPagina));
        const tiendaId = $('filtroTiendaInventario').value;
        const tienda = tiendas.find(t => Number(t.id) === Number(tiendaId));

        pagina = Math.max(1, Math.min(pagina, paginas));
        const inicio = (pagina - 1) * porPagina;
        const registros = filtrados.slice(inicio, inicio + porPagina);

        $('contadorInventario').textContent = `${formato(filtrados.length)} registros`;
        $('paginaInventario').textContent = `Página ${pagina} de ${paginas}`;
        $('btnInventarioAnterior').disabled = pagina === 1;
        $('btnInventarioSiguiente').disabled = pagina === paginas;

        if (!registros.length) {
            $('tablaInventario').innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No se encontraron variantes con estos filtros.</td></tr>';
            return;
        }

        $('tablaInventario').innerHTML = registros.map(v => `<tr>
            <td><strong>${escapar(v.producto?.nombre)}</strong><br><small class="text-muted">${escapar(v.producto?.marca?.nombre)}</small></td>
            <td><small>${escapar(v.sku)}</small></td>
            <td>${escapar(v.talla?.nombre)}</td>
            <td>${escapar(v.color?.nombre)}</td>
            <td><small>${escapar(tienda?.nombre || 'Todas las sucursales')}</small></td>
            <td><strong>${formato(v.stock)}</strong></td>
            <td>${etiquetaEstado(v.estado)}</td>
            <td class="text-end">
                <div class="d-inline-flex gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-accion="detalle" data-id="${v.id}" title="Ver distribución" aria-label="Ver distribución"><i class="bi bi-eye"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-accion="ajuste" data-id="${v.id}" title="Ajustar existencias" aria-label="Ajustar existencias"><i class="bi bi-sliders"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-accion="salida" data-id="${v.id}" title="Registrar salida" aria-label="Registrar salida"><i class="bi bi-box-arrow-right"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-accion="traslado" data-id="${v.id}" title="Trasladar mercancía" aria-label="Trasladar mercancía"><i class="bi bi-arrow-left-right"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-accion="historial" data-id="${v.id}" title="Ver historial de movimientos" aria-label="Ver historial de movimientos"><i class="bi bi-clock-history"></i></button>
                </div>
            </td>
        </tr>`).join('');
    }

    //eventos de filtros
    $('buscarInventario').addEventListener('input', () => { pagina = 1; renderizarInventario(); });

    ['filtroTiendaInventario', 'filtroStockInventario', 'filtroMarcaInventario'].forEach(id => {
        $(id).addEventListener('change', () => { pagina = 1; renderizarInventario(); });
    });

    $('btnLimpiarInventario').addEventListener('click', () => {
        ['buscarInventario', 'filtroTiendaInventario', 'filtroStockInventario', 'filtroMarcaInventario'].forEach(id => $(id).value = '');
        pagina = 1;
        renderizarInventario();
    });

    $('btnInventarioAnterior').addEventListener('click', () => { pagina--; renderizarInventario(); });
    $('btnInventarioSiguiente').addEventListener('click', () => { pagina++; renderizarInventario(); });
    $('btnActualizarInventario').addEventListener('click', async () => {
        await cargarInventario();
        if ($('tabHistorialInventario').classList.contains('active')) await cargarHistorial();
    });

   //modales de inventario
    const modalDetalle = new bootstrap.Modal($('modalDetalleInventario'));
    const operaciones = ['ajuste', 'salida', 'traslado'];
    const modales = Object.fromEntries(operaciones.map(o => [o, new bootstrap.Modal($(`modalInventario-${o}`))]));
    const formularios = Object.fromEntries(operaciones.map(o => [o, $(`formInventario-${o}`)]));
    const contextos = {};
    const rutasOperaciones = { ajuste: 'ajustar', salida: 'salida', traslado: 'trasladar' };
    let consultandoDetalle = false;

    function descripcionVariante(v) {
        return `<strong>${escapar(v.producto?.nombre)}</strong>
            <div class="small text-muted mt-1">SKU: ${escapar(v.sku)} · Talla: ${escapar(v.talla?.nombre)} · Color: ${escapar(v.color?.nombre)}</div>`;
    }

    function mostrarAvisoModal(form, mensaje, tipo = 'danger') {
        const aviso = form.querySelector('[data-aviso]');
        aviso.className = `alert alert-${tipo}`;
        aviso.textContent = mensaje;
        aviso.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        aviso.focus({ preventScroll: true });
    }

    function limpiarAvisoModal(form) {
        const aviso = form.querySelector('[data-aviso]');
        aviso.className = 'alert d-none';
        aviso.textContent = '';
    }

    function estadoSucursal(variante, tienda, umbral) {
        if (!activo(variante.activo) || !activo(variante.producto?.activo) || !activo(tienda.activa)) return 'inactivo';
        if (!tienda.asignada) return 'sin_asignar';
        if (Number(tienda.stock) === 0) return 'agotado';
        if (Number(tienda.stock) <= Number(umbral)) return 'bajo';
        return 'disponible';
    }

    //mostrar distribucion de una variante
    function abrirDetalle(datos) {
        $('detalleProductoInventario').innerHTML = descripcionVariante(datos.variante);
        $('detalleTiendasInventario').innerHTML = datos.tiendas.map(t => `<tr>
            <td>${escapar(t.nombre)}</td>
            <td><strong>${formato(t.stock)}</strong></td>
            <td>${etiquetaEstado(estadoSucursal(datos.variante, t, datos.stock_minimo))}</td>
        </tr>`).join('');
        $('detalleTotalInventario').textContent = formato(datos.tiendas.reduce((s, t) => s + Number(t.stock), 0));
        modalDetalle.show();
    }

    function opcionesTiendas(registros, texto = 'Seleccionar sucursal') {
        return `<option value="">${escapar(texto)}</option>` + registros.map(t => `<option value="${t.id}">${escapar(t.nombre)} — ${formato(t.stock)} unidades</option>`).join('');
    }

    function tiendaSeleccionada(operacion, id) {
        return contextos[operacion]?.tiendas.find(t => Number(t.id) === Number(id));
    }

    //restablecer confirmacion cuando se modifican los datos
    function reiniciarConfirmacion(form) {
        form.querySelector('[data-confirmacion]').classList.add('d-none');
        form.querySelector('[data-confirmar]').checked = false;
        const boton = form.querySelector('[data-guardar]');
        boton.innerHTML = '<i class="bi bi-check-lg me-1"></i>Revisar operación';
    }

    //actualizar sucursales de destino
    function actualizarDestinos(form) {
        const origen = form.querySelector('[data-origen]').value;
        const destino = form.querySelector('[data-destino]');
        const anterior = destino.value;
        const registros = contextos.traslado.tiendas.filter(t => activo(t.activa) && Number(t.id) !== Number(origen));

        destino.innerHTML = opcionesTiendas(registros, 'Seleccionar destino');
        if (registros.some(t => String(t.id) === anterior)) destino.value = anterior;
    }

    //calcular resultado estimado de una operacion
    function calcularOperacion(form) {
        const operacion = form.dataset.operacion;
        const origen = tiendaSeleccionada(operacion, form.querySelector('[data-origen]').value);
        const cantidadTexto = form.querySelector('[data-cantidad]').value;
        const cantidad = Number(cantidadTexto);
        const global = contextos[operacion].tiendas.reduce((s, t) => s + Number(t.stock), 0);

        if (!origen || !activo(origen.activa)) return { error: 'Selecciona una sucursal válida.' };
        if (cantidadTexto === '' || !Number.isInteger(cantidad) || cantidad > 999999) return { error: 'Ingresa una cantidad entera válida.' };

        const actual = Number(origen.stock);

        if (operacion === 'ajuste') {
            if (cantidad < 0) return { error: 'Las existencias no pueden ser negativas.' };
            if (cantidad === actual) return { error: 'La nueva existencia coincide con la actual.' };

            return { origen, actual, posterior: cantidad, diferencia: cantidad - actual, global, globalPosterior: global + cantidad - actual };
        }

        if (cantidad <= 0) return { error: 'La cantidad debe ser mayor que cero.' };
        if (cantidad > actual) return { error: 'No existen suficientes unidades en esta sucursal.' };

        if (operacion === 'traslado') {
            const destino = tiendaSeleccionada(operacion, form.querySelector('[data-destino]').value);
            if (!destino || !activo(destino.activa)) return { error: 'Selecciona la sucursal de destino.' };
            if (Number(origen.id) === Number(destino.id)) return { error: 'Las sucursales deben ser diferentes.' };

            return { origen, destino, actual, posterior: actual - cantidad, destinoActual: Number(destino.stock), destinoPosterior: Number(destino.stock) + cantidad, global, globalPosterior: global };
        }

        return {
            origen, actual, posterior: actual - cantidad, diferencia: -cantidad, global, globalPosterior: global - cantidad,
            destinoSalida: $('destinoSalidaInventario').selectedOptions[0]?.textContent || '',
            destinatario: $('destinatarioSalidaInventario').value.trim()
        };
    }

    function actualizarResumen(form) {
        const operacion = form.dataset.operacion;
        const origen = tiendaSeleccionada(operacion, form.querySelector('[data-origen]').value);
        const cantidad = form.querySelector('[data-cantidad]');
        const resumen = form.querySelector('[data-resumen]');
        form.querySelector('[data-stock-actual]').textContent = formato(origen?.stock ?? 0);
        cantidad.max = operacion === 'ajuste' ? 999999 : Math.min(Number(origen?.stock ?? 0), 999999);

        const resultado = calcularOperacion(form);

        if (resultado.error) {
            resumen.textContent = resultado.error;
            return;
        }

        resumen.innerHTML = `<div class="d-flex justify-content-between gap-2 mb-2">
                <span>${escapar(resultado.origen.nombre)}</span>
                <strong>${formato(resultado.actual)} → ${formato(resultado.posterior)}</strong>
            </div>
            ${resultado.destino ? `<div class="d-flex justify-content-between gap-2 mb-2"><span>${escapar(resultado.destino.nombre)}</span><strong>${formato(resultado.destinoActual)} → ${formato(resultado.destinoPosterior)}</strong></div>` : ''}
            <hr class="my-2">
            <div class="d-flex justify-content-between gap-2"><strong>Existencias generales</strong><strong>${formato(resultado.global)} → ${formato(resultado.globalPosterior)}</strong></div>
            ${resultado.destinoSalida ? `<hr class="my-2"><div><strong>Destino:</strong> ${escapar(resultado.destinoSalida)}${resultado.destinatario ? ` — ${escapar(resultado.destinatario)}` : ''}</div>` : ''}`;
    }

    //destinos permitidos segun tipo de salida
    const destinosSalida = {
        DANOS: [['DESECHO', 'Desecho o destrucción'], ['OTRO', 'Otro destino']],
        PERDIDA: [['DESCONOCIDO', 'Sin destino conocido']],
        DEVOLUCION_PROVEEDOR: [['PROVEEDOR', 'Proveedor']],
        DONACION: [['PERSONA', 'Persona'], ['ORGANIZACION', 'Organización']],
        USO_INTERNO: [['DEPARTAMENTO', 'Departamento responsable']],
        OTROS: [['OTRO', 'Otro destino']]
    };

    function actualizarDestinatario() {
        const destino = $('destinoSalidaInventario').value;
        const requerido = !['DESECHO', 'DESCONOCIDO', ''].includes(destino);
        const campo = $('destinatarioSalidaInventario');

        $('grupoDestinatarioInventario').classList.toggle('d-none', !requerido);
        campo.required = requerido;
        campo.disabled = !requerido;

        if (!requerido) campo.value = '';
    }

    function actualizarDestinosSalida() {
        const tipo = $('motivoSalidaInventario').value;
        const destinos = destinosSalida[tipo] || [];
        $('destinoSalidaInventario').innerHTML = destinos.map(([valor, texto]) => `<option value="${valor}">${texto}</option>`).join('');
        $('destinatarioSalidaInventario').value = '';
        actualizarDestinatario();
    }

    $('motivoSalidaInventario').addEventListener('change', actualizarDestinosSalida);
    $('destinoSalidaInventario').addEventListener('change', actualizarDestinatario);

    //preparar formulario de operacion
    function abrirOperacion(operacion, datos) {
        const form = formularios[operacion];
        contextos[operacion] = datos;

        form.reset();
        limpiarAvisoModal(form);
        reiniciarConfirmacion(form);

        if (operacion === 'salida') actualizarDestinosSalida();

        form.elements.variante_id.value = datos.variante.id;
        form.querySelector('[data-producto]').innerHTML = descripcionVariante(datos.variante);
        form.querySelector('[data-contador-motivo]').textContent = '0';

        const selector = form.querySelector('[data-origen]');
        const disponibles = datos.tiendas.filter(t => activo(t.activa) && (operacion === 'ajuste' || Number(t.stock) > 0));
        const seleccionada = $('filtroTiendaInventario').value;

        selector.innerHTML = opcionesTiendas(disponibles);

        if (disponibles.some(t => String(t.id) === seleccionada)) {
            selector.value = seleccionada;
        } else if (disponibles.length > 0) {
            selector.value = disponibles[0].id;
        }

        if (operacion === 'traslado') actualizarDestinos(form);

        if (operacion === 'ajuste') {
            const origen = tiendaSeleccionada(operacion, selector.value);
            form.querySelector('[data-cantidad]').value = origen?.stock ?? '';
        }

        actualizarResumen(form);
        form.querySelector('[data-guardar]').disabled = disponibles.length === 0;

        modales[operacion].show();

        if (disponibles.length === 0) {
            form.querySelector('[data-aviso]').className = 'alert alert-warning';
            form.querySelector('[data-aviso]').textContent = 'No existen sucursales disponibles para realizar esta operación.';
        }
    }

    //eventos de los formularios
    operaciones.forEach(operacion => {
        const form = formularios[operacion];

        form.querySelector('[data-origen]').addEventListener('change', () => {
            if (operacion === 'traslado') actualizarDestinos(form);

            if (operacion === 'ajuste') {
                const tienda = tiendaSeleccionada(operacion, form.querySelector('[data-origen]').value);
                form.querySelector('[data-cantidad]').value = tienda?.stock ?? '';
            }

            reiniciarConfirmacion(form);
            limpiarAvisoModal(form);
            actualizarResumen(form);
        });

        form.addEventListener('input', evento => {
            if (evento.target.matches('[data-confirmar]')) return;

            form.querySelector('[data-contador-motivo]').textContent = form.elements.motivo.value.length;
            reiniciarConfirmacion(form);
            limpiarAvisoModal(form);
            actualizarResumen(form);
        });

        form.addEventListener('change', evento => {
            if (evento.target.matches('[data-confirmar], [data-origen]')) return;

            reiniciarConfirmacion(form);
            actualizarResumen(form);
        });

        form.addEventListener('submit', async evento => {
            evento.preventDefault();

            const boton = form.querySelector('[data-guardar]');
            if (boton.disabled) return;
            limpiarAvisoModal(form);

            const resultado = calcularOperacion(form);

            if (resultado.error) {
                mostrarAvisoModal(form, resultado.error);
                return;
            }

            if (!form.elements.motivo.value.trim()) {
                mostrarAvisoModal(form, 'Debes indicar el motivo de la operación.');
                return;
            }

            const confirmacion = form.querySelector('[data-confirmacion]');
            const confirmar = form.querySelector('[data-confirmar]');

            if (confirmacion.classList.contains('d-none')) {
                confirmacion.classList.remove('d-none');
                boton.innerHTML = `<i class="bi bi-check-lg me-1"></i>${boton.dataset.texto}`;
                confirmacion.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                confirmar.focus({ preventScroll: true });
                return;
            }

            if (!confirmar.checked) {
                mostrarAvisoModal(form, 'Debes confirmar que has revisado las cantidades.', 'warning');
                return;
            }

            const payload = Object.fromEntries(new FormData(form).entries());
            const varianteId = payload.variante_id;
            delete payload.variante_id;

            if (operacion === 'traslado') {
                payload.stock_origen_esperado = resultado.actual;
                payload.stock_destino_esperado = resultado.destinoActual;
            } else {
                payload.stock_esperado = resultado.actual;
            }

            boton.disabled = true;
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

            const controles = Array.from(form.querySelectorAll('input, select, textarea, button')).filter(c => !c.disabled && c !== boton);
            controles.forEach(c => c.disabled = true);

            try {
                const datos = await consultar(`${base}/${varianteId}/${rutasOperaciones[operacion]}`, { method: 'POST', body: JSON.stringify(payload) });

                modales[operacion].hide();
                await cargarInventario();

                avisar(datos.mensaje || 'Operación realizada correctamente.');
                $('avisoInventarios').scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (error) {
                reiniciarConfirmacion(form);

                try {
                    const datosActualizados = await consultar(`${base}/${varianteId}`);
                    contextos[operacion] = datosActualizados;
                    const selector = form.querySelector('[data-origen]');
                    const anterior = selector.value;
                    const registros = datosActualizados.tiendas.filter(t => activo(t.activa) && (operacion === 'ajuste' || Number(t.stock) > 0));
                    selector.innerHTML = opcionesTiendas(registros);
                    selector.value = anterior;

                    if (operacion === 'traslado') actualizarDestinos(form);
                    actualizarResumen(form);
                } catch (errorConsulta) {
                    mostrarAvisoModal(form, 'No fue posible actualizar las existencias. Cierra el modal y vuelve a consultar el inventario.');
                    return;
                }

                mostrarAvisoModal(form, error.message);
            } finally {
                controles.forEach(c => c.disabled = false);
                boton.disabled = false;
                reiniciarConfirmacion(form);
            }
        });
    });

    //abrir acciones desde la tabla
    $('tablaInventario').addEventListener('click', async evento => {
        const boton = evento.target.closest('[data-accion]');
        if (!boton || consultandoDetalle) return;

        const accion = boton.dataset.accion;
        const varianteId = boton.dataset.id;

        if (accion === 'historial') {
            abrirHistorialVariante(varianteId);
            return;
        }

        consultandoDetalle = true;
        boton.disabled = true;

        try {
            const datos = await consultar(`${base}/${varianteId}`);

            if (accion === 'detalle') abrirDetalle(datos);
            else if (operaciones.includes(accion)) abrirOperacion(accion, datos);
        } catch (error) {
            avisar(error.message, 'danger');
            $('avisoInventarios').scrollIntoView({ behavior: 'smooth', block: 'start' });
        } finally {
            consultandoDetalle = false;
            boton.disabled = false;
        }
    });


    //historial de movimientos
    let paginaHistorial = 1, paginasHistorial = 1;
    let varianteHistorial = null, temporizadorHistorial;
    let solicitudHistorial = 0, consultandoMovimiento = false;
    const modalMovimiento = new bootstrap.Modal($('modalMovimientoInventario'));
    const filtrosHistorial = ['buscarHistorial', 'filtroTiendaHistorial', 'filtroTipoHistorial', 'filtroDesdeHistorial', 'filtroHastaHistorial'];

    const nombresSalidas = {
        DANOS: 'Daños',
        PERDIDA: 'Pérdida de mercancía',
        DEVOLUCION_PROVEEDOR: 'Devolución al proveedor',
        DONACION: 'Donación',
        USO_INTERNO: 'Uso interno',
        OTROS: 'Otros'
    };

    const nombresDestinos = {
        DESECHO: 'Desecho o destrucción',
        DESCONOCIDO: 'Sin destino conocido',
        PROVEEDOR: 'Proveedor',
        PERSONA: 'Persona',
        ORGANIZACION: 'Organización',
        DEPARTAMENTO: 'Departamento responsable',
        OTRO: 'Otro destino'
    };

    //conservar filtro de sucursal
    function cargarTiendasHistorial() {
        const selector = $('filtroTiendaHistorial');
        const anterior = selector.value;
        selector.innerHTML = '<option value="">Todas las sucursales</option>' + tiendas.map(t => `<option value="${t.id}">${escapar(t.nombre)}${activo(t.activa) ? '' : ' (Inactiva)'}</option>`).join('');
        selector.value = anterior;
    }

    function fechaMovimiento(valor) {
        if (!valor) return 'No registrada';
        const fecha = new Date(valor);
        if (Number.isNaN(fecha.getTime())) return valor;
        return fecha.toLocaleString('es-HN', { timeZone: 'America/Tegucigalpa', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function stockHistorico(valor) {
        return valor === null || valor === undefined ? 'No registrado' : formato(valor);
    }

    function cantidadMovimiento(valor) {
        const cantidad = Number(valor);
        return `${cantidad > 0 ? '+' : ''}${formato(cantidad)}`;
    }

    //clasificar movimientos sin modificar su tipo original
    function clasificarMovimiento(m) {
        if (String(m.referencia ?? '').startsWith('TR-')) {
            return { tipo: 'TRASLADO', texto: Number(m.cantidad) < 0 ? 'Traslado: salida' : 'Traslado: entrada', color: 'primary', icono: 'bi-arrow-left-right' };
        }

        if (m.tipo === 'AJUSTE' && m.motivo_salida) {
            return { tipo: 'SALIDA', texto: 'Salida de mercancía', color: 'danger', icono: 'bi-box-arrow-right' };
        }

        const tipos = {
            COMPRA: ['Compra', 'success', 'bi-truck'],
            VENTA: ['Venta', 'dark', 'bi-cart-check'],
            AJUSTE: ['Ajuste', 'warning text-dark', 'bi-sliders'],
            GARANTIA: ['Garantía', 'secondary', 'bi-arrow-repeat']
        };

        const [texto, color, icono] = tipos[m.tipo] || ['Movimiento', 'secondary', 'bi-box'];
        return { tipo: m.tipo, texto, color, icono };
    }

    function etiquetaMovimiento(m) {
        const tipo = clasificarMovimiento(m);
        return `<span class="badge bg-${tipo.color}"><i class="bi ${tipo.icono} me-1"></i>${tipo.texto}</span>`;
    }

    function mostrarAvisoHistorial(mensaje, tipo = 'danger') {
        const aviso = $('avisoHistorial');
        aviso.className = `alert alert-${tipo}`;
        aviso.textContent = mensaje;
        aviso.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        aviso.focus({ preventScroll: true });
    }

    function limpiarAvisoHistorial() {
        $('avisoHistorial').className = 'alert d-none';
        $('avisoHistorial').textContent = '';
    }

    //consultar movimientos con paginacion del servidor
    async function cargarHistorial() {
        clearTimeout(temporizadorHistorial);
        const solicitud = ++solicitudHistorial;
        const desde = $('filtroDesdeHistorial').value;
        const hasta = $('filtroHastaHistorial').value;

        limpiarAvisoHistorial();
        $('btnHistorialAnterior').disabled = true;
        $('btnHistorialSiguiente').disabled = true;
        $('btnActualizarHistorial').disabled = false;

        if (desde && hasta && desde > hasta) {
            $('tablaHistorial').innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Revisa las fechas seleccionadas.</td></tr>';
            $('contadorHistorial').textContent = '— movimientos';
            $('paginaHistorial').textContent = '';
            mostrarAvisoHistorial('La fecha final debe ser igual o posterior a la fecha inicial.', 'warning');
            return;
        }

        const parametros = new URLSearchParams({ page: paginaHistorial });
        const filtros = {
            buscar: $('buscarHistorial').value.trim(),
            tienda_id: $('filtroTiendaHistorial').value,
            tipo: $('filtroTipoHistorial').value,
            desde,
            hasta,
            variante_id: varianteHistorial
        };

        Object.entries(filtros).forEach(([clave, valor]) => {
            if (valor) parametros.set(clave, valor);
        });

        $('btnActualizarHistorial').disabled = true;
        $('tablaHistorial').innerHTML = '<tr><td colspan="9" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Cargando movimientos...</td></tr>';

        try {
            const datos = await consultar(`${app.dataset.movimientos}?${parametros.toString()}`);
            if (solicitud !== solicitudHistorial) return;

            paginaHistorial = Number(datos.current_page);
            paginasHistorial = Math.max(1, Number(datos.last_page));

            if (paginaHistorial > paginasHistorial) {
                paginaHistorial = paginasHistorial;
                await cargarHistorial();
                return;
            }

            $('contadorHistorial').textContent = `${formato(datos.total)} movimientos`;
            $('paginaHistorial').textContent = `Página ${paginaHistorial} de ${paginasHistorial}`;
            $('btnHistorialAnterior').disabled = paginaHistorial <= 1;
            $('btnHistorialSiguiente').disabled = paginaHistorial >= paginasHistorial;

            renderizarHistorial(datos.data);
        } catch (error) {
            if (solicitud !== solicitudHistorial) return;
            $('tablaHistorial').innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">No se pudo cargar el historial.</td></tr>';
            $('contadorHistorial').textContent = '— movimientos';
            $('paginaHistorial').textContent = '';
            mostrarAvisoHistorial(error.message);
        } finally {
            if (solicitud === solicitudHistorial) $('btnActualizarHistorial').disabled = false;
        }
    }

    //renderizar movimientos
    function renderizarHistorial(movimientos) {
        if (!movimientos.length) {
            $('tablaHistorial').innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No se encontraron movimientos con estos filtros.</td></tr>';
            return;
        }

        $('tablaHistorial').innerHTML = movimientos.map(m => `<tr>
            <td><small>${escapar(fechaMovimiento(m.created_at))}</small></td>
            <td>
                <strong>${escapar(m.variante?.producto?.nombre || 'Producto no disponible')}</strong><br>
                <small class="text-muted">${escapar(m.variante?.sku || 'Sin SKU')} · ${escapar(m.variante?.talla?.nombre || '—')} · ${escapar(m.variante?.color?.nombre || '—')}</small>
            </td>
            <td><small>${escapar(m.tienda?.nombre || 'Sin sucursal registrada')}</small></td>
            <td>${etiquetaMovimiento(m)}</td>
            <td><strong class="${Number(m.cantidad) > 0 ? 'text-success' : 'text-danger'}">${cantidadMovimiento(m.cantidad)}</strong></td>
            <td>${stockHistorico(m.stock_anterior)}</td>
            <td>${stockHistorico(m.stock_posterior)}</td>
            <td><small>${escapar(m.usuario?.name || 'No registrado')}</small></td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-movimiento="${Number(m.id)}" title="Ver detalle del movimiento" aria-label="Ver detalle del movimiento"><i class="bi bi-eye"></i></button>
            </td>
        </tr>`).join('');
    }

    //mostrar informacion de una sucursal durante un movimiento
    function tarjetaMovimiento(m, titulo) {
        return `<div class="border rounded p-3 h-100">
            <small class="text-muted">${escapar(titulo)}</small>
            <h6 class="fw-semibold mt-1">${escapar(m.tienda?.nombre || 'Sin sucursal registrada')}</h6>
            <h3 class="${Number(m.cantidad) > 0 ? 'text-success' : 'text-danger'}">${cantidadMovimiento(m.cantidad)} <small class="fs-6">unidades</small></h3>
            <hr class="my-2">
            <div class="d-flex justify-content-between gap-2"><span class="text-muted">Anterior</span><strong>${stockHistorico(m.stock_anterior)}</strong></div>
            <div class="d-flex justify-content-between gap-2"><span class="text-muted">Posterior</span><strong>${stockHistorico(m.stock_posterior)}</strong></div>
        </div>`;
    }

    //mostrar detalle de movimientos relacionados
    function detalleTraslado(relacionados, movimiento) {
        const salida = relacionados.find(m => Number(m.cantidad) < 0);
        const entrada = relacionados.find(m => Number(m.cantidad) > 0);
        const completo = relacionados.length === 2 && salida && entrada && Number(salida.cantidad) + Number(entrada.cantidad) === 0 && salida.tienda_id != null && entrada.tienda_id != null && Number(salida.tienda_id) !== Number(entrada.tienda_id);

        if (!completo) {
            return `<div class="alert alert-warning">No se encontraron todos los movimientos relacionados con este traslado.</div>${tarjetaMovimiento(movimiento, 'Movimiento registrado')}`;
        }

        return `<div class="row g-3 mb-3">
            <div class="col-12 col-md-6">${tarjetaMovimiento(salida, 'Sucursal de origen')}</div>
            <div class="col-12 col-md-6">${tarjetaMovimiento(entrada, 'Sucursal de destino')}</div>
        </div>
        <div class="alert alert-light border d-flex justify-content-between flex-wrap gap-2">
            <span><i class="bi bi-check-circle me-2"></i>Unidades trasladadas</span>
            <strong>${formato(entrada.cantidad)}</strong>
        </div>
        <div class="small text-muted mb-3">El traslado conserva las existencias generales de la variante.</div>`;
    }

    //mostrar destino de mercancia
    function detalleSalida(m) {
        if (!m.motivo_salida) return '';

        return `<div class="border rounded p-3 mt-3">
            <h6 class="fw-semibold"><i class="bi bi-box-arrow-right me-2"></i>Destino de la mercancía</h6>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <small class="text-muted d-block">Tipo de salida</small>
                    <strong>${escapar(nombresSalidas[m.motivo_salida] || m.motivo_salida)}</strong>
                </div>
                <div class="col-12 col-md-6">
                    <small class="text-muted d-block">Destino</small>
                    <strong>${escapar(nombresDestinos[m.destino] || m.destino || 'No registrado')}</strong>
                </div>
                ${m.destinatario ? `<div class="col-12"><small class="text-muted d-block">Destinatario</small><strong>${escapar(m.destinatario)}</strong></div>` : ''}
            </div>
        </div>`;
    }

    //abrir detalle del movimiento
    function abrirMovimiento(datos) {
        const m = datos.movimiento;
        const tipo = clasificarMovimiento(m);

        $('tituloMovimientoInventario').innerHTML = `<i class="bi ${tipo.icono} me-2"></i>${tipo.tipo === 'TRASLADO' ? 'Detalle del traslado' : 'Detalle del movimiento'}`;

        $('contenidoMovimientoInventario').innerHTML = `
            <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <strong>${escapar(m.variante?.producto?.nombre || 'Producto no disponible')}</strong>
                    ${etiquetaMovimiento(m)}
                </div>
                <div class="small text-muted mt-1">SKU: ${escapar(m.variante?.sku || '—')} · Talla: ${escapar(m.variante?.talla?.nombre || '—')} · Color: ${escapar(m.variante?.color?.nombre || '—')}</div>
            </div>
            ${tipo.tipo === 'TRASLADO' ? detalleTraslado(datos.relacionados || [], m) : tarjetaMovimiento(m, 'Sucursal')}
            ${detalleSalida(m)}
            <div class="border rounded p-3 mt-3">
                <h6 class="fw-semibold"><i class="bi bi-info-circle me-2"></i>Información del registro</h6>
                <div class="row g-3">
                    <div class="col-6"><small class="text-muted d-block">Número de movimiento</small><strong>#${Number(m.id)}</strong></div>
                    <div class="col-6"><small class="text-muted d-block">Fecha y hora</small><strong>${escapar(fechaMovimiento(m.created_at))}</strong></div>
                    <div class="col-12"><small class="text-muted d-block">Responsable</small><strong>${escapar(m.usuario?.name || 'No registrado')}</strong></div>
                    <div class="col-12"><small class="text-muted d-block">Motivo</small><div class="text-break">${escapar(m.motivo || 'No registrado')}</div></div>
                    <div class="col-12"><small class="text-muted d-block">Referencia</small><div class="text-break font-monospace small">${escapar(m.referencia || 'Sin referencia')}</div></div>
                    ${m.compra_detalle_id ? `<div class="col-12"><small class="text-muted d-block">Detalle de compra asociado</small><strong>#${Number(m.compra_detalle_id)}</strong></div>` : ''}
                </div>
            </div>
            ${m.stock_anterior == null || m.stock_posterior == null ? '<div class="alert alert-light border mt-3 mb-0"><i class="bi bi-info-circle me-2"></i>Este registro histórico no contiene todos los datos de existencias por sucursal.</div>' : ''}
        `;

        modalMovimiento.show();
    }

    //consultar historial de una variante especifica
    function abrirHistorialVariante(id) {
        const variante = variantes.find(v => Number(v.id) === Number(id));
        if (!variante) return;

        varianteHistorial = Number(id);
        filtrosHistorial.forEach(campo => $(campo).value = '');
        $('filtroTiendaHistorial').value = $('filtroTiendaInventario').value;
        $('nombreVarianteHistorial').textContent = `${variante.producto?.nombre || 'Producto'} — ${variante.sku}`;
        $('varianteHistorialSeleccionada').classList.remove('d-none');
        $('varianteHistorialSeleccionada').classList.add('d-flex');
        paginaHistorial = 1;

        if ($('tabHistorialInventario').classList.contains('active')) {
            cargarHistorial();
        } else {
            bootstrap.Tab.getOrCreateInstance($('tabHistorialInventario')).show();
        }
    }

    function quitarVarianteHistorial() {
        varianteHistorial = null;
        $('varianteHistorialSeleccionada').classList.remove('d-flex');
        $('varianteHistorialSeleccionada').classList.add('d-none');
        $('nombreVarianteHistorial').textContent = '';
    }

    //eventos del historial
    $('tabHistorialInventario').addEventListener('shown.bs.tab', cargarHistorial);
    $('btnActualizarHistorial').addEventListener('click', cargarHistorial);

    $('buscarHistorial').addEventListener('input', () => {
        clearTimeout(temporizadorHistorial);
        solicitudHistorial++;
        paginaHistorial = 1;
        $('btnHistorialAnterior').disabled = true;
        $('btnHistorialSiguiente').disabled = true;
        temporizadorHistorial = setTimeout(cargarHistorial, 350);
    });

    ['filtroTiendaHistorial', 'filtroTipoHistorial', 'filtroDesdeHistorial', 'filtroHastaHistorial'].forEach(id => {
        $(id).addEventListener('change', () => {
            paginaHistorial = 1;
            cargarHistorial();
        });
    });

    $('btnLimpiarHistorial').addEventListener('click', () => {
        filtrosHistorial.forEach(id => $(id).value = '');
        quitarVarianteHistorial();
        paginaHistorial = 1;
        cargarHistorial();
    });

    $('btnQuitarVarianteHistorial').addEventListener('click', () => {
        quitarVarianteHistorial();
        paginaHistorial = 1;
        cargarHistorial();
    });

    $('btnHistorialAnterior').addEventListener('click', () => {
        if (paginaHistorial <= 1) return;
        paginaHistorial--;
        cargarHistorial();
    });

    $('btnHistorialSiguiente').addEventListener('click', () => {
        if (paginaHistorial >= paginasHistorial) return;
        paginaHistorial++;
        cargarHistorial();
    });

    $('tablaHistorial').addEventListener('click', async evento => {
        const boton = evento.target.closest('[data-movimiento]');
        if (!boton || consultandoMovimiento) return;

        consultandoMovimiento = true;
        boton.disabled = true;

        try {
            const parametros = new URLSearchParams({ detalle_id: boton.dataset.movimiento });
            const datos = await consultar(`${app.dataset.movimientos}?${parametros.toString()}`);
            abrirMovimiento(datos);
        } catch (error) {
            mostrarAvisoHistorial(error.message);
        } finally {
            consultandoMovimiento = false;
            boton.disabled = false;
        }
    });


    cargarInventario();
});