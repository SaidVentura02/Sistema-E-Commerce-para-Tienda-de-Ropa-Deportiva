document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appProductos');
    if (!app) return;

    const $ = id => document.getElementById(id);
    const base = app.dataset.base, imagenDefault = app.dataset.imagen, csrf = app.dataset.csrf;
    const modal = id => bootstrap.Modal.getOrCreateInstance($(id));
    const dinero = valor => 'L ' + Number(valor || 0).toLocaleString('es-HN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const escapar = valor => String(valor ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]));
    const normalizar = valor => String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const activo = valor => valor === true || Number(valor) === 1;
    const texto = (id, valor) => $(id).textContent = valor ?? '—';
    const valor = (id, dato) => $(id).value = dato ?? '';
    const mostrar = (id, visible = true) => $(id).classList.toggle('d-none', !visible);
    const filtros = ['filtroMarca', 'filtroCategoria', 'filtroDisciplina', 'filtroTienda', 'filtroGenero', 'filtroEstadoProducto', 'filtroPrecioProducto', 'filtroInventario'];

    let productos = [], variantes = [], proveedores = [], catalogos = {}, stockMinimo = 0;
    let productoActual = null, multimediaActual = null, urlTemporalImagen = null, urlTemporalModelo = null;

    // Peticiones y notificaciones
    async function peticion(url, metodo = 'GET', datos = null) {
        const opciones = {method: metodo, credentials: 'same-origin', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}};
        if (datos instanceof FormData) opciones.body = datos;
        else if (datos !== null) {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(datos);
        }
        const respuesta = await fetch(url, opciones);
        const resultado = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok) throw new Error(resultado.errors ? Object.values(resultado.errors).flat().join('\n') : resultado.message || `Error en la solicitud (${respuesta.status}).`);
        return resultado;
    }

    function aviso(id, mensaje = '', tipo = 'success') {
        const elemento = $(id);
        elemento.className = mensaje ? `alert alert-${tipo} mb-3` : 'd-none';
        elemento.textContent = mensaje;
        elemento.style.whiteSpace = 'pre-line';
    }

    async function ejecutar(boton, errores, operacion) {
        boton.disabled = true;
        aviso(errores);
        try { await operacion(); }
        catch (error) { aviso(errores, error.message, 'danger'); }
        finally { boton.disabled = false; }
    }

    function asignarImagen(id, url) {
        const imagen = $(id);
        imagen.onerror = () => { imagen.onerror = null; imagen.src = imagenDefault; };
        imagen.src = url || imagenDefault;
    }

    function opciones(id, datos, inicial, seleccion = '', filtrarActivos = false) {
        $(id).innerHTML = `<option value="">${escapar(inicial)}</option>` + datos.filter(d => !filtrarActivos || activo(d.activa) || String(d.id) === String(seleccion)).map(d => `<option value="${escapar(d.id)}">${escapar(d.nombre)}${d.tipo ? ' (' + escapar(d.tipo) + ')' : ''}${d.activa !== undefined && !activo(d.activa) ? ' (Inactiva)' : ''}</option>`).join('');
        valor(id, seleccion);
    }

    const botonAccion = (accion, id, icono, titulo, clase = 'secondary') => `<button type="button" class="btn btn-sm btn-outline-${clase}" data-accion="${accion}" data-id="${id}" title="${titulo}" aria-label="${titulo}"><i class="bi bi-${icono}"></i></button>`;
    const etiqueta = (mensaje, clase) => `<span class="badge ${clase}">${escapar(mensaje)}</span>`;

    // Carga inicial
    async function cargarCatalogos() {
        catalogos = await peticion(app.dataset.catalogos);
        opciones('filtroMarca', catalogos.marcas, 'Todas');
        opciones('filtroCategoria', catalogos.categorias, 'Todas');
        opciones('filtroDisciplina', catalogos.disciplinas, 'Todas');
        opciones('filtroTienda', catalogos.tiendas, 'Todas');
        opciones('varianteTalla', catalogos.tallas, 'Seleccione una talla');
        opciones('varianteColor', catalogos.colores, 'Seleccione un color');
    }

    async function cargarProductos() {
        const datos = await peticion(app.dataset.listado);
        productos = datos.productos;
        stockMinimo = Number(datos.stock_minimo);
        actualizarContadores();
        renderizarProductos();
    }

    //existencias del producto segun sucursal
    function productoEnSucursal(p, tiendaId = $('filtroTienda').value) {
        if (!tiendaId) return p;

        const distribucion = (p.distribucion || []).find(d => String(d.tienda_id) === String(tiendaId));
        if (!distribucion) return null;

        return { ...p, ...distribucion, nombre: p.nombre, tienda: p.tienda };
    }

    function actualizarContadores() {
        const tiendaId = $('filtroTienda').value;
        const registros = productos.map(p => productoEnSucursal(p, tiendaId)).filter(Boolean);
        const tienda = catalogos.tiendas?.find(t => String(t.id) === tiendaId);

        texto('totalProductos', registros.length);
        texto('totalProductosActivos', registros.filter(p => activo(p.activo)).length);
        texto('totalVariantesBajas', registros.reduce((s, p) => s + Number(p.variantes_bajas_count || 0), 0));
        texto('totalVariantesAgotadas', registros.reduce((s, p) => s + Number(p.variantes_agotadas_count || 0), 0));
        texto('umbralStockProductos', stockMinimo);
        texto('alcanceStockProductos', tienda?.nombre || 'Todas las sucursales');
    }

    //listado y filtros
    function cumpleInventario(p, filtro) {
        const agotadas = Number(p.variantes_agotadas_count), bajas = Number(p.variantes_bajas_count), cantidad = Number(p.variantes_activas_count);

        switch (filtro) {
            case 'criticas': return agotadas + bajas > 0;
            case 'agotadas': return agotadas > 0;
            case 'bajas': return bajas > 0;
            case 'sin_stock': return activo(p.activo) && cantidad > 0 && Number(p.stock_total) === 0;
            case 'disponibles': return activo(p.activo) && cantidad > 0 && agotadas + bajas === 0 && Number(p.stock_total) > 0;
            case 'sin_variantes': return cantidad === 0;
            default: return true;
        }
    }

    function mostrarDistribucionProducto(p, tiendaId) {
        const registros = p.distribucion || [];

        if (tiendaId) {
            const tienda = registros.find(t => String(t.tienda_id) === String(tiendaId));
            return `<small>${escapar(tienda?.nombre || 'Sin asignar')}</small>`;
        }

        if (!registros.length) return '<span class="text-muted small">Sin asignar</span>';

        return registros.map(t => `<small class="d-block mb-1">${escapar(t.nombre)}<br><strong>${Number(t.stock_total)} uds.</strong></small>`).join('');
    }

    function renderizarProductos() {
        const busqueda = normalizar($('buscarProducto').value);
        const [marca, categoria, disciplina, tienda, genero, estado, precio, inventario] = filtros.map(id => $(id).value);
        const registros = productos.map(p => productoEnSucursal(p, tienda)).filter(Boolean);

        actualizarContadores();

        const resultado = registros.filter(p =>
            normalizar([p.nombre, p.slug, p.marca?.nombre, p.categoria?.nombre, p.disciplina?.nombre].join(' ')).includes(busqueda)
            && (!marca || String(p.marca_id) === marca)
            && (!categoria || String(p.categoria_id) === categoria)
            && (!disciplina || String(p.disciplina_id) === disciplina)
            && (!genero || p.genero === genero)
            && (!estado || activo(p.activo) === (estado === 'activos'))
            && (!precio || (precio === 'ofertas' && Number(p.precio_oferta) > 0) || (precio === 'normal' && !Number(p.precio_oferta)) || (precio === 'destacados' && activo(p.destacado)))
            && cumpleInventario(p, inventario)
        );

        texto('contadorProductos', `${resultado.length} de ${registros.length} registros`);
        $('tablaProductos').innerHTML = resultado.map(p => {
            const agotadas = Number(p.variantes_agotadas_count), bajas = Number(p.variantes_bajas_count);
            const stockClase = !activo(p.activo) ? 'text-muted' : agotadas > 0 ? 'text-danger' : bajas > 0 ? 'text-warning' : Number(p.variantes_activas_count) > 0 ? 'text-success' : 'text-muted';
            const oferta = Number(p.precio_oferta) > 0;

            return `<tr>
                <td><div class="d-flex align-items-center gap-2"><img class="rounded border object-fit-contain flex-shrink-0" width="48" height="48" src="${escapar(p.url_imagen || imagenDefault)}" alt="Producto" loading="lazy"><div><strong>${escapar(p.nombre)}</strong><small class="d-block text-muted">${escapar(p.genero)}${p.modelo_3d ? ' · Modelo 3D' : ''}</small></div></div></td>
                <td>${escapar(p.marca?.nombre || '—')}<small class="d-block text-muted">${escapar(p.categoria?.nombre || '—')}</small></td>
                <td>${mostrarDistribucionProducto(p, tienda)}</td>
                <td><strong>${dinero(oferta ? p.precio_oferta : p.precio)}</strong>${oferta ? `<small class="d-block text-muted text-decoration-line-through">${dinero(p.precio)}</small>` : ''}</td>
                <td><strong class="${stockClase}">${Number(p.stock_total)} uds.</strong>${agotadas ? `<small class="d-block text-danger">${agotadas} agotadas</small>` : ''}${bajas ? `<small class="d-block text-warning">${bajas} con stock bajo</small>` : ''}</td>
                <td>${Number(p.variantes_count)} registradas<small class="d-block text-muted">${Number(p.variantes_activas_count)} activas</small></td>
                <td>${etiqueta(activo(p.activo) ? 'Activo' : 'Inactivo', activo(p.activo) ? 'text-bg-success' : 'text-bg-secondary')}${activo(p.destacado) ? '<small class="d-block mt-1"><i class="bi bi-star-fill text-warning"></i> Destacado</small>' : ''}</td>
                <td><div class="d-flex justify-content-end flex-wrap gap-1">${botonAccion('detalle', p.id, 'eye', 'Ver detalles')}${botonAccion('editar', p.id, 'pencil', 'Editar producto')}${botonAccion('variantes', p.id, 'layers', 'Administrar variantes')}${botonAccion('multimedia', p.id, 'images', 'Archivos multimedia')}${botonAccion('proveedores', p.id, 'truck', 'Consultar proveedores')}${botonAccion('estado', p.id, 'power', 'Cambiar estado', activo(p.activo) ? 'danger' : 'success')}</div></td>
            </tr>`;
        }).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No se encontraron productos.</td></tr>';

        $('tablaProductos').querySelectorAll('img').forEach(img => img.onerror = () => { img.onerror = null; img.src = imagenDefault; });
    }

    $('buscarProducto').addEventListener('input', renderizarProductos);
    filtros.forEach(id => $(id).addEventListener('change', renderizarProductos));
    $('btnLimpiarFiltros').addEventListener('click', () => {
        valor('buscarProducto', '');
        filtros.forEach(id => valor(id, ''));
        renderizarProductos();
    });

    // Registro y edición
    function abrirFormulario(p = null) {
        $('formProducto').reset();
        aviso('erroresProducto');
        valor('productoId', p?.id);
        texto('tituloModalProducto', p ? 'Editar producto' : 'Nuevo producto');
        opciones('productoMarca', catalogos.marcas, 'Seleccione una marca', p?.marca_id, true);
        opciones('productoCategoria', catalogos.categorias, 'Seleccione una categoría', p?.categoria_id);
        opciones('productoDisciplina', catalogos.disciplinas, 'Seleccione una disciplina', p?.disciplina_id);
        opciones('productoTienda', catalogos.tiendas, 'Seleccione una sucursal', p?.tienda_id, true);
        valor('productoNombre', p?.nombre);
        valor('productoDescripcion', p?.descripcion);
        valor('productoGenero', p?.genero);
        valor('productoPrecio', p?.precio);
        valor('productoOferta', p?.precio_oferta);
        $('productoDestacado').checked = activo(p?.destacado);
        $('productoTienda').disabled = !!p;
        $('productoMarca').disabled = !!p && Number(p.proveedores_count) > 0;
        mostrar('notaSucursalProducto', !!p);
        mostrar('notaNuevoProducto', !p);
        modal('modalProducto').show();
    }

    $('btnNuevoProducto').addEventListener('click', () => abrirFormulario());
    $('formProducto').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar($('btnGuardarProducto'), 'erroresProducto', async () => {
            const id = $('productoId').value;
            const datos = {
                nombre: $('productoNombre').value.trim(), descripcion: $('productoDescripcion').value.trim() || null,
                marca_id: $('productoMarca').value, categoria_id: $('productoCategoria').value, disciplina_id: $('productoDisciplina').value,
                tienda_id: $('productoTienda').value, genero: $('productoGenero').value, precio: $('productoPrecio').value,
                precio_oferta: $('productoOferta').value || null, destacado: $('productoDestacado').checked
            };
            if (datos.precio_oferta && Number(datos.precio_oferta) >= Number(datos.precio)) throw new Error('El precio de oferta debe ser menor que el precio normal.');
            const resultado = await peticion(id ? `${base}/${id}` : base, id ? 'PUT' : 'POST', datos);
            modal('modalProducto').hide();
            aviso('avisoProductos', resultado.message);
            await cargarProductos();
        });
    });

    // Detalles del producto
    async function abrirDetalle(p) {
        const detalle = await peticion(`${base}/${p.id}`);
        const seleccionado = productoEnSucursal(p) || p;
        const tiendaId = $('filtroTienda').value;
        const tienda = catalogos.tiendas.find(t => String(t.id) === tiendaId);

        asignarImagen('detalleImagenProducto', detalle.url_imagen);
        texto('detalleNombreProducto', detalle.nombre);
        texto('detalleDescripcionProducto', detalle.descripcion || 'Sin descripción.');
        $('detalleEtiquetasProducto').innerHTML = etiqueta(activo(detalle.activo) ? 'Activo' : 'Inactivo', activo(detalle.activo) ? 'text-bg-success' : 'text-bg-secondary') + etiqueta(detalle.genero, 'text-bg-light') + (activo(detalle.destacado) ? etiqueta('Destacado', 'text-bg-warning') : '');

        const oferta = Number(detalle.precio_oferta) > 0;
        texto('detallePrecioProducto', dinero(oferta ? detalle.precio_oferta : detalle.precio));
        texto('detallePrecioAnterior', oferta ? dinero(detalle.precio) : '');
        texto('detalleDescuentoProducto', oferta ? `-${Math.round((1 - detalle.precio_oferta / detalle.precio) * 100)}%` : '');
        mostrar('detalleDescuentoProducto', oferta);

        texto('detalleMarcaProducto', detalle.marca?.nombre);
        texto('detalleCategoriaProducto', detalle.categoria?.nombre);
        texto('detalleDisciplinaProducto', detalle.disciplina?.nombre);
        texto('detalleGeneroProducto', detalle.genero);
        texto('detalleTiendaProducto', tienda?.nombre || 'Todas las sucursales');
        texto('detalleModeloProducto', detalle.modelo_3d ? 'Registrado' : 'Sin modelo');
        texto('detalleStockProducto', seleccionado.stock_total);
        texto('detalleVariantesProducto', seleccionado.variantes_activas_count);
        texto('detalleAgotadasProducto', seleccionado.variantes_agotadas_count);
        texto('detalleBajasProducto', seleccionado.variantes_bajas_count);
        texto('detalleProveedoresProducto', detalle.proveedores_count);
        texto('detalleFechaProducto', detalle.created_at ? new Date(detalle.created_at).toLocaleDateString('es-HN') : '—');

        $('detalleVerCatalogo').href = `${app.dataset.publico}/${p.id}`;
        mostrar('detalleVerCatalogo', activo(detalle.activo));
        modal('modalDetalleProducto').show();
    }

    // Estado del producto
    function abrirEstado(p) {
        const nuevo = !activo(p.activo);
        aviso('erroresEstadoProducto');
        valor('estadoProductoId', p.id);
        valor('nuevoEstadoProducto', nuevo ? '1' : '0');
        texto('tituloEstadoProducto', nuevo ? 'Activar producto' : 'Desactivar producto');
        texto('nombreEstadoProducto', p.nombre);
        texto('mensajeEstadoProducto', nuevo ? '¿Desea publicar este producto?' : '¿Desea desactivar este producto?');
        texto('notaEstadoProducto', nuevo ? 'Debe contar con una marca, sucursal y al menos una variante activa.' : 'Se conservarán sus existencias, variantes, proveedores e historial.');
        $('iconoEstadoProducto').className = `bi bi-power display-5 ${nuevo ? 'text-success' : 'text-danger'}`;
        texto('btnConfirmarEstadoProducto', nuevo ? 'Activar producto' : 'Desactivar producto');
        modal('modalEstadoProducto').show();
    }

    $('formEstadoProducto').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar($('btnConfirmarEstadoProducto'), 'erroresEstadoProducto', async () => {
            const resultado = await peticion(`${base}/${$('estadoProductoId').value}/estado`, 'PATCH', {activo: $('nuevoEstadoProducto').value === '1'});
            modal('modalEstadoProducto').hide();
            aviso('avisoProductos', resultado.message);
            await cargarProductos();
        });
    });

    //administracion de variantes
    async function abrirVariantes(p) {
        productoActual = p;
        valor('variantesProductoId', p.id);
        texto('nombreProductoVariantes', p.nombre);
        valor('buscarVariante', '');
        valor('filtroVariantesModal', '');
        opciones('filtroSucursalVariantes', catalogos.tiendas, 'Todas las sucursales', $('filtroTienda').value);
        aviso('avisoVariantes');
        mostrar('confirmacionEstadoVariante', false);
        reiniciarVariante();
        await cargarVariantes();
        modal('modalVariantesProducto').show();
    }

    async function cargarVariantes() {
        const datos = await peticion(`${base}/${$('variantesProductoId').value}/variantes`);
        variantes = datos.variantes;
        texto('umbralVariantesModal', datos.stock_minimo);
        renderizarVariantes();
    }

    function variantesEnSucursal() {
        const tiendaId = $('filtroSucursalVariantes').value;
        if (!tiendaId) return variantes;

        const tienda = catalogos.tiendas.find(t => String(t.id) === tiendaId);
        const umbral = Number($('umbralVariantesModal').textContent);

        return variantes.map(v => {
            const inventario = (v.inventarios || []).find(i => String(i.tienda_id) === tiendaId);
            if (!inventario) return null;

            const stock = Number(inventario.stock);
            const alerta_stock = !activo(productoActual?.activo) ? 'producto_inactivo' : !activo(v.activo) ? 'inactiva' : !activo(tienda?.activa) ? 'sucursal_inactiva' : stock === 0 ? 'agotada' : stock <= umbral ? 'bajo' : 'disponible';

            return { ...v, stock, alerta_stock };
        }).filter(Boolean);
    }

    function renderizarVariantes() {
        const busqueda = normalizar($('buscarVariante').value), filtro = $('filtroVariantesModal').value;
        const tiendaId = $('filtroSucursalVariantes').value;
        const registros = variantesEnSucursal();

        texto('totalVariantesModal', registros.length);
        texto('stockVariantesModal', registros.filter(v => activo(v.activo)).reduce((s, v) => s + Number(v.stock), 0));
        texto('agotadasVariantesModal', registros.filter(v => v.alerta_stock === 'agotada').length);
        texto('bajasVariantesModal', registros.filter(v => v.alerta_stock === 'bajo').length);

        const resultado = registros.filter(v => normalizar([v.talla?.nombre, v.color?.nombre, v.sku, v.codigo_barras].join(' ')).includes(busqueda) && (!filtro || (filtro === 'criticas' && ['agotada', 'bajo'].includes(v.alerta_stock)) || (filtro === 'inactiva' ? !activo(v.activo) : v.alerta_stock === filtro)));

        const alertas = {
            agotada: ['Agotada', 'text-bg-danger'],
            bajo: ['Stock bajo', 'text-bg-warning'],
            disponible: ['Disponible', 'text-bg-success'],
            inactiva: ['Inactiva', 'text-bg-secondary'],
            producto_inactivo: ['Producto inactivo', 'text-bg-secondary'],
            sucursal_inactiva: ['Sucursal inactiva', 'text-bg-secondary']
        };

        $('tablaVariantesProducto').innerHTML = resultado.map(v => {
            const alerta = alertas[v.alerta_stock] || ['Sin alerta', 'text-bg-secondary'];
            const color = /^#[0-9a-f]{6}$/i.test(v.color?.codigo_hex || '') ? v.color.codigo_hex : '#cccccc';
            const distribucion = tiendaId ? '' : (v.inventarios || []).map(i => `<small class="d-block text-muted">${escapar(i.tienda?.nombre || 'Sucursal')}: ${Number(i.stock)} uds.</small>`).join('');

            return `<tr>
                <td>${escapar(v.talla?.nombre || '—')}<small class="d-block text-muted">${escapar(v.talla?.tipo || '')}</small></td>
                <td><span class="d-inline-block rounded-circle border me-1" style="width:14px;height:14px;background:${color}"></span>${escapar(v.color?.nombre || '—')}</td>
                <td>${escapar(v.sku)}</td><td>${escapar(v.codigo_barras || '—')}</td>
                <td><strong>${Number(v.stock)}</strong>${distribucion}</td><td>${etiqueta(alerta[0], alerta[1])}</td>
                <td>${etiqueta(activo(v.activo) ? 'Activa' : 'Inactiva', activo(v.activo) ? 'text-bg-success' : 'text-bg-secondary')}</td>
                <td><div class="d-flex justify-content-end gap-1">${botonAccion('editar-variante', v.id, 'pencil', 'Editar variante')}${botonAccion('estado-variante', v.id, 'power', 'Cambiar estado', activo(v.activo) ? 'danger' : 'success')}</div></td>
            </tr>`;
        }).join('') || '<tr><td colspan="8" class="text-center text-muted py-3">No se encontraron variantes asignadas con estos filtros.</td></tr>';

        texto('contadorVariantesModal', `${resultado.length} de ${registros.length} variantes`);
    }

    $('filtroSucursalVariantes').addEventListener('change', renderizarVariantes);

    function reiniciarVariante() {
        $('formVariante').reset();
        valor('varianteId', '');
        $('varianteTalla').disabled = false;
        $('varianteColor').disabled = false;
        texto('tituloFormVariante', 'Nueva variante');
        texto('notaFormVariante', 'Las variantes nuevas comienzan con 0 unidades.');
        texto('btnGuardarVariante', 'Registrar variante');
        mostrar('btnCancelarEdicionVariante', false);
        aviso('erroresVariante');
    }

    function editarVariante(v) {
        aviso('erroresVariante');
        valor('varianteId', v.id);
        valor('varianteTalla', v.talla_id);
        valor('varianteColor', v.color_id);
        valor('varianteSku', v.sku);
        valor('varianteCodigoBarras', v.codigo_barras);
        $('varianteTalla').disabled = true;
        $('varianteColor').disabled = true;
        texto('tituloFormVariante', 'Editar variante');
        texto('notaFormVariante', 'No se permite cambiar talla, color ni existencias.');
        texto('btnGuardarVariante', 'Guardar cambios');
        mostrar('btnCancelarEdicionVariante');
        $('formVariante').scrollIntoView({behavior: 'smooth', block: 'nearest'});
    }

    $('buscarVariante').addEventListener('input', renderizarVariantes);
    $('filtroVariantesModal').addEventListener('change', renderizarVariantes);
    $('btnCancelarEdicionVariante').addEventListener('click', reiniciarVariante);
    $('formVariante').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar($('btnGuardarVariante'), 'erroresVariante', async () => {
            const id = $('varianteId').value, productoId = $('variantesProductoId').value;
            const datos = {sku: $('varianteSku').value.trim(), codigo_barras: $('varianteCodigoBarras').value.trim() || null};
            if (!id) Object.assign(datos, {talla_id: $('varianteTalla').value, color_id: $('varianteColor').value});
            const resultado = await peticion(`${base}/${productoId}/variantes${id ? '/' + id : ''}`, id ? 'PUT' : 'POST', datos);
            reiniciarVariante();
            aviso('avisoVariantes', resultado.message);
            await cargarVariantes();
            await cargarProductos();
        });
    });

    function estadoVariante(v) {
        const nuevo = !activo(v.activo);
        valor('estadoVarianteId', v.id);
        valor('nuevoEstadoVariante', nuevo ? '1' : '0');
        texto('tituloEstadoVariante', nuevo ? 'Activar variante' : 'Desactivar variante');
        texto('mensajeEstadoVariante', `${nuevo ? 'Activar' : 'Desactivar'} talla ${v.talla?.nombre}, color ${v.color?.nombre}, SKU ${v.sku}. Sus existencias se conservarán.`);
        aviso('erroresEstadoVariante');
        mostrar('confirmacionEstadoVariante');
        $('confirmacionEstadoVariante').scrollIntoView({behavior: 'smooth', block: 'nearest'});
    }

    $('btnCancelarEstadoVariante').addEventListener('click', () => mostrar('confirmacionEstadoVariante', false));
    $('formEstadoVariante').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar($('btnConfirmarEstadoVariante'), 'erroresEstadoVariante', async () => {
            const resultado = await peticion(`${base}/${$('variantesProductoId').value}/variantes/${$('estadoVarianteId').value}/estado`, 'PATCH', {activo: $('nuevoEstadoVariante').value === '1'});
            mostrar('confirmacionEstadoVariante', false);
            aviso('avisoVariantes', resultado.message);
            await cargarVariantes();
            await cargarProductos();
        });
    });

    $('tablaVariantesProducto').addEventListener('click', e => {
        const boton = e.target.closest('[data-accion]');
        if (!boton) return;
        const variante = variantes.find(v => String(v.id) === boton.dataset.id);
        if (!variante) return;
        if (boton.dataset.accion === 'editar-variante') editarVariante(variante);
        if (boton.dataset.accion === 'estado-variante') estadoVariante(variante);
    });

    // Archivos multimedia
    function liberarTemporales() {
        if (urlTemporalImagen) URL.revokeObjectURL(urlTemporalImagen);
        if (urlTemporalModelo) URL.revokeObjectURL(urlTemporalModelo);
        urlTemporalImagen = null;
        urlTemporalModelo = null;
    }

    function visualizarModelo(url) {
        const contenedor = $('visorModelo3DProducto');
        contenedor.replaceChildren();
        mostrar('visorModelo3DProducto', !!url);
        mostrar('sinModelo3DProducto', !url);
        if (!url) return;
        const visor = document.createElement('model-viewer');
        visor.setAttribute('src', url);
        visor.setAttribute('alt', 'Modelo 3D del producto');
        visor.setAttribute('camera-controls', '');
        visor.setAttribute('auto-rotate', '');
        visor.style.width = '100%';
        visor.style.height = '100%';
        visor.addEventListener('error', () => {
            mostrar('visorModelo3DProducto', false);
            mostrar('sinModelo3DProducto');
            texto('mensajeModelo3DProducto', 'No se pudo cargar el modelo 3D.');
        });
        contenedor.appendChild(visor);
    }

    async function cargarMultimedia() {
        multimediaActual = await peticion(`${base}/${$('multimediaProductoId').value}/multimedia`);
        asignarImagen('vistaPreviaImagenProducto', multimediaActual.url_imagen);
        texto('nombreArchivoModelo3D', multimediaActual.modelo_3d?.split('/').pop() || 'Ninguno');
        texto('mensajeModelo3DProducto', multimediaActual.modelo_3d ? 'Archivo no disponible localmente' : 'Sin modelo 3D registrado');
        mostrar('enlaceModelo3DProducto', !!multimediaActual.url_modelo_3d);
        mostrar('btnRetirarModelo3DProducto', !!multimediaActual.modelo_3d);
        $('enlaceModelo3DProducto').href = multimediaActual.url_modelo_3d || '#';
        visualizarModelo(multimediaActual.url_modelo_3d);
    }

    async function abrirMultimedia(p) {
        liberarTemporales();
        valor('multimediaProductoId', p.id);
        texto('nombreProductoMultimedia', p.nombre);
        $('formImagenProducto').reset();
        $('formModelo3DProducto').reset();
        ['avisoMultimedia', 'erroresImagenProducto', 'erroresModelo3DProducto'].forEach(id => aviso(id));
        mostrar('confirmacionRetirarModelo3D', false);
        await cargarMultimedia();
        modal('modalMultimediaProducto').show();
    }

    $('archivoImagenProducto').addEventListener('change', () => {
        const archivo = $('archivoImagenProducto').files[0];
        if (urlTemporalImagen) URL.revokeObjectURL(urlTemporalImagen);
        urlTemporalImagen = null;
        aviso('erroresImagenProducto');
        if (!archivo) return asignarImagen('vistaPreviaImagenProducto', multimediaActual?.url_imagen);
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(archivo.type) || archivo.size > 2 * 1024 * 1024) {
            aviso('erroresImagenProducto', 'Seleccione una imagen JPG, PNG o WebP de hasta 2 MB.', 'danger');
            $('archivoImagenProducto').value = '';
            return asignarImagen('vistaPreviaImagenProducto', multimediaActual?.url_imagen);
        }
        urlTemporalImagen = URL.createObjectURL(archivo);
        asignarImagen('vistaPreviaImagenProducto', urlTemporalImagen);
    });

    $('archivoModelo3DProducto').addEventListener('change', () => {
        const archivo = $('archivoModelo3DProducto').files[0];
        if (urlTemporalModelo) URL.revokeObjectURL(urlTemporalModelo);
        urlTemporalModelo = null;
        aviso('erroresModelo3DProducto');
        if (!archivo) return visualizarModelo(multimediaActual?.url_modelo_3d);
        if (!archivo.name.toLowerCase().endsWith('.glb') || archivo.size > 20 * 1024 * 1024) {
            aviso('erroresModelo3DProducto', 'Seleccione un archivo GLB de hasta 20 MB.', 'danger');
            $('archivoModelo3DProducto').value = '';
            return visualizarModelo(multimediaActual?.url_modelo_3d);
        }
        urlTemporalModelo = URL.createObjectURL(archivo);
        visualizarModelo(urlTemporalModelo);
    });

    $('formImagenProducto').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar($('btnGuardarImagenProducto'), 'erroresImagenProducto', async () => {
            const resultado = await peticion(`${base}/${$('multimediaProductoId').value}/imagen`, 'POST', new FormData(e.target));
            if (urlTemporalImagen) URL.revokeObjectURL(urlTemporalImagen);
            urlTemporalImagen = null;
            e.target.reset();
            multimediaActual.url_imagen = resultado.url_imagen;
            asignarImagen('vistaPreviaImagenProducto', resultado.url_imagen);
            aviso('avisoMultimedia', resultado.message);
            await cargarProductos();
            const p = productos.find(p => String(p.id) === $('multimediaProductoId').value);
            if (p) p.url_imagen = resultado.url_imagen;
            renderizarProductos();
        });
    });

    $('formModelo3DProducto').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar($('btnGuardarModelo3DProducto'), 'erroresModelo3DProducto', async () => {
            const resultado = await peticion(`${base}/${$('multimediaProductoId').value}/modelo-3d`, 'POST', new FormData(e.target));
            if (urlTemporalModelo) URL.revokeObjectURL(urlTemporalModelo);
            urlTemporalModelo = null;
            e.target.reset();
            aviso('avisoMultimedia', resultado.message);
            await cargarMultimedia();
            await cargarProductos();
        });
    });

    $('btnRetirarModelo3DProducto').addEventListener('click', () => {
        mostrar('confirmacionRetirarModelo3D');
        $('confirmacionRetirarModelo3D').scrollIntoView({behavior: 'smooth', block: 'nearest'});
    });
    $('btnCancelarRetirarModelo3D').addEventListener('click', () => mostrar('confirmacionRetirarModelo3D', false));
    $('btnConfirmarRetirarModelo3D').addEventListener('click', () => {
        ejecutar($('btnConfirmarRetirarModelo3D'), 'avisoMultimedia', async () => {
            const resultado = await peticion(`${base}/${$('multimediaProductoId').value}/modelo-3d`, 'DELETE');
            mostrar('confirmacionRetirarModelo3D', false);
            $('formModelo3DProducto').reset();
            if (urlTemporalModelo) URL.revokeObjectURL(urlTemporalModelo);
            urlTemporalModelo = null;
            aviso('avisoMultimedia', resultado.message);
            await cargarMultimedia();
            await cargarProductos();
        });
    });

    $('modalMultimediaProducto').addEventListener('hidden.bs.modal', () => {
        $('visorModelo3DProducto').replaceChildren();
        liberarTemporales();
    });

    // Proveedores y costos comerciales
    const proveedorDisponible = p => activo(p.activo) && activo(p.pivot?.activo);
    const costoProveedor = p => p.pivot?.costo_referencia == null ? null : Number(p.pivot.costo_referencia);

    async function abrirProveedores(p) {
        valor('proveedoresProductoId', p.id);
        texto('nombreProductoProveedores', p.nombre);
        valor('buscarProveedorProducto', '');
        valor('ordenProveedoresProducto', 'nombre');
        aviso('avisoProveedoresProducto');
        proveedores = await peticion(`${base}/${p.id}/proveedores`);
        const disponibles = proveedores.filter(proveedorDisponible);
        const costos = disponibles.map(costoProveedor).filter(c => c !== null && Number.isFinite(c));
        texto('totalProveedoresProducto', proveedores.length);
        texto('activosProveedoresProducto', disponibles.length);
        texto('menorCostoProducto', costos.length ? dinero(Math.min(...costos)) : '—');
        texto('mayorCostoProducto', costos.length ? dinero(Math.max(...costos)) : '—');
        renderizarProveedores();
        modal('modalProveedoresProducto').show();
    }

    function renderizarProveedores() {
        const busqueda = normalizar($('buscarProveedorProducto').value), orden = $('ordenProveedoresProducto').value;
        const resultado = proveedores.filter(p => normalizar([p.nombre, p.correo, p.telefono, p.pivot?.codigo_proveedor].join(' ')).includes(busqueda));
        resultado.sort((a, b) => {
            if (orden === 'nombre') return a.nombre.localeCompare(b.nombre);
            const ca = costoProveedor(a), cb = costoProveedor(b);
            if (ca === null) return cb === null ? 0 : 1;
            if (cb === null) return -1;
            return orden === 'menor_costo' ? ca - cb : cb - ca;
        });
        $('tablaProveedoresProducto').innerHTML = resultado.map(p => `<tr>
            <td><strong>${escapar(p.nombre)}</strong></td>
            <td>${escapar(p.telefono || '—')}<small class="d-block text-muted">${escapar(p.correo || '')}</small></td>
            <td>${escapar(p.pivot?.codigo_proveedor || '—')}</td>
            <td>${costoProveedor(p) === null ? 'Sin costo' : dinero(costoProveedor(p))}</td>
            <td>${etiqueta(proveedorDisponible(p) ? 'Disponible' : 'No disponible', proveedorDisponible(p) ? 'text-bg-success' : 'text-bg-secondary')}</td>
        </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-3">No se encontraron proveedores asociados.</td></tr>';
        texto('contadorProveedoresProducto', `${resultado.length} de ${proveedores.length} proveedores`);
    }

    $('buscarProveedorProducto').addEventListener('input', renderizarProveedores);
    $('ordenProveedoresProducto').addEventListener('change', renderizarProveedores);

    // Acciones del listado principal
    $('tablaProductos').addEventListener('click', async e => {
        const boton = e.target.closest('[data-accion]');
        if (!boton) return;
        const p = productos.find(p => String(p.id) === boton.dataset.id);
        if (!p) return;
        boton.disabled = true;
        try {
            switch (boton.dataset.accion) {
                case 'detalle': await abrirDetalle(p); break;
                case 'editar': abrirFormulario(p); break;
                case 'estado': abrirEstado(p); break;
                case 'variantes': await abrirVariantes(p); break;
                case 'multimedia': await abrirMultimedia(p); break;
                case 'proveedores': await abrirProveedores(p); break;
            }
        } catch (error) { aviso('avisoProductos', error.message, 'danger'); }
        finally { boton.disabled = false; }
    });

    // Inicialización
    async function iniciar() {
        $('btnNuevoProducto').disabled = true;
        try {
            await Promise.all([cargarCatalogos(), cargarProductos()]);
            $('btnNuevoProducto').disabled = false;
        } catch (error) {
            aviso('avisoProductos', error.message, 'danger');
            $('tablaProductos').innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">No se pudieron cargar los productos.</td></tr>';
        }
    }

    iniciar();
});