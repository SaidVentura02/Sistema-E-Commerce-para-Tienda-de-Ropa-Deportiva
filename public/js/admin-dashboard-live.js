document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('adminDashboardLive');
    if (!contenedor) return;

    const urlMetricas = contenedor.dataset.urlMetricas;
    const intervaloMs = parseInt(contenedor.dataset.intervalo || '15000', 10);
    if (!urlMetricas) return;

    const escapeHtml = (texto) => String(texto ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const formatoMoneda = (valor) => {
        const num = Number(valor || 0);
        const signo = num < 0 ? '-' : '';
        const abs = Math.abs(num).toFixed(2);
        const [entero, decimales] = abs.split('.');
        const enteroFormateado = Number(entero).toLocaleString('en-US');
        return {
            enteroFormateado: `${signo}${enteroFormateado}`,
            decimales,
            completo: `${signo}L ${enteroFormateado}.${decimales}`
        };
    };

    const setText = (id, valor) => {
        const el = document.getElementById(id);
        if (el) el.textContent = valor;
    };

    const actualizarDashboard = async () => {
        if (document.hidden) return;

        try {
            const resp = await fetch(urlMetricas, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!resp.ok) return;

            const data = await resp.json();
            if (!data.ok) return;

            // 1. KPIs
            const kpis = data.kpis || {};
            const ventas = formatoMoneda(kpis.ventas_mes);
            const ticket = formatoMoneda(kpis.ticket_promedio);

            const elVentas = document.getElementById('kpi-ventas-mes');
            if (elVentas) elVentas.innerHTML = `L ${ventas.enteroFormateado}<span>.${ventas.decimales}</span>`;

            const varVentas = Number(kpis.variacion_ventas || 0);
            setText('kpi-variacion-ventas', `${varVentas >= 0 ? '+' : ''}${varVentas.toFixed(1)}%`);

            setText('kpi-pedidos-registrados', Number(kpis.pedidos_registrados || 0).toLocaleString('en-US'));

            const varPedidos = Number(kpis.variacion_pedidos || 0);
            setText('kpi-variacion-pedidos', `${varPedidos >= 0 ? '+' : ''}${varPedidos.toFixed(1)}%`);

            const elTicket = document.getElementById('kpi-ticket-promedio');
            if (elTicket) elTicket.innerHTML = `L ${ticket.enteroFormateado}<span>.${ticket.decimales}</span>`;

            setText('kpi-pedidos-entregados', Number(kpis.pedidos_entregados || 0).toLocaleString('en-US'));
            setText('kpi-porcentaje-entregados', `${kpis.porcentaje_entregados ?? 0}% de los pedidos`);

            // 2. Balance General Contable
            const bal = data.balance || {};
            setText('bg-efectivo', formatoMoneda(bal.efectivo_caja_bancos).completo);
            setText('bg-cuentas-cobrar', formatoMoneda(bal.cuentas_por_cobrar).completo);
            setText('bg-inventario', formatoMoneda(bal.inventario_mercancias).completo);
            setText('bg-total-activo-corriente', formatoMoneda(bal.total_activo_corriente).completo);
            setText('bg-total-activo', formatoMoneda(bal.total_activo).completo);

            setText('bg-isv-pagar', formatoMoneda(bal.isv_por_pagar).completo);
            setText('bg-obligaciones-pedidos', formatoMoneda(bal.obligaciones_pedidos).completo);
            setText('bg-cuentas-pagar', formatoMoneda(bal.cuentas_por_pagar).completo);
            setText('bg-total-pasivo-corriente', formatoMoneda(bal.total_pasivo_corriente).completo);
            setText('bg-total-pasivo', formatoMoneda(bal.total_pasivo).completo);

            setText('bg-capital-reservas', formatoMoneda(bal.capital_reservas).completo);
            setText('bg-utilidad-neta', formatoMoneda(bal.utilidad_neta_ejercicio).completo);
            setText('bg-total-patrimonio', formatoMoneda(bal.total_patrimonio).completo);
            setText('bg-total-pasivo-patrimonio', formatoMoneda(bal.total_pasivo_patrimonio).completo);

            // 3. Pedidos recientes
            const tbodyPedidos = document.getElementById('tbody-pedidos-live');
            const pedidos = Array.isArray(data.ultimos_pedidos) ? data.ultimos_pedidos : [];
            if (tbodyPedidos) {
                if (pedidos.length === 0) {
                    tbodyPedidos.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Aún no hay pedidos registrados en el sistema.</td></tr>';
                } else {
                    tbodyPedidos.innerHTML = pedidos.map(ped => `
                        <tr>
                            <td>
                                <strong>${escapeHtml(ped.codigo)}</strong>
                                <small>${escapeHtml(ped.fecha_corta)}</small>
                            </td>
                            <td>${escapeHtml(ped.tienda)}</td>
                            <td class="fw-semibold">${formatoMoneda(ped.total).completo}</td>
                            <td><span class="order-status ${escapeHtml(ped.clase_estado)}"><span></span> ${escapeHtml(ped.texto_estado)}</span></td>
                        </tr>
                    `).join('');
                }
            }

            // 4. Inventario crítico
            const listaCritico = document.getElementById('lista-inventario-critico-live');
            const criticos = Array.isArray(data.inventario_critico) ? data.inventario_critico : [];
            const estilos = [
                { clase: 'product-one', icono: 'bi-box-seam' },
                { clase: 'product-two', icono: 'bi-lightning' },
                { clase: 'product-three', icono: 'bi-exclamation-circle' }
            ];
            if (listaCritico) {
                if (criticos.length === 0) {
                    listaCritico.innerHTML = '<div class="text-muted small py-3"><i class="bi bi-check-circle-fill text-success me-1"></i> Todo el inventario tiene stock saludable.</div>';
                } else {
                    listaCritico.innerHTML = criticos.map((item, idx) => {
                        const est = estilos[idx % estilos.length];
                        const stockNum = Number(item.stock || 0);
                        const udLabel = stockNum === 1 ? 'ud.' : 'uds.';
                        const tiendaTxt = item.tienda ? ` · ${escapeHtml(item.tienda)}` : '';
                        return `
                            <div class="inventory-item">
                                <span class="product-icon ${est.clase}"><i class="bi ${est.icono}"></i></span>
                                <span class="inventory-name">
                                    <strong>${escapeHtml(item.producto)}</strong>
                                    <small>Talla ${escapeHtml(item.talla)} · ${escapeHtml(item.color)}${tiendaTxt}</small>
                                </span>
                                <span class="stock-chip">${stockNum} ${udLabel}</span>
                            </div>
                        `;
                    }).join('');
                }
            }

            // 5. Actividad reciente
            const timelineEl = document.getElementById('timeline-actividad-live');
            if (timelineEl) {
                const itemsAct = [];
                pedidos.slice(0, 3).forEach(pedAct => {
                    let dotClase = '';
                    let tituloAct = 'Nuevo pedido registrado';
                    if (pedAct.estado_upper === 'ENTREGADO' || pedAct.estado_upper === 'COMPLETADO') {
                        dotClase = 'bright';
                        tituloAct = 'Pedido entregado';
                    } else if (pedAct.estado_upper === 'ENVIADO' || pedAct.estado_upper === 'EN_CAMINO') {
                        tituloAct = 'Pedido en ruta';
                    } else if (pedAct.estado_upper === 'CANCELADO') {
                        dotClase = 'orange';
                    }

                    itemsAct.push(`
                        <div class="timeline-item">
                            <span class="timeline-dot ${dotClase}"></span>
                            <div>
                                <strong>${escapeHtml(tituloAct)}</strong>
                                <p>${escapeHtml(pedAct.codigo)} · ${escapeHtml(pedAct.tienda)} (${formatoMoneda(pedAct.total).completo})</p>
                                <small>${escapeHtml(pedAct.hace_tiempo)}</small>
                            </div>
                        </div>
                    `);
                });

                if (criticos.length > 0) {
                    const alerta = criticos[0];
                    const stockAlerta = Number(alerta.stock || 0);
                    const udSingularPlural = stockAlerta === 1 ? 'unidad' : 'unidades';
                    itemsAct.push(`
                        <div class="timeline-item">
                            <span class="timeline-dot orange"></span>
                            <div>
                                <strong>Alerta de inventario</strong>
                                <p>${escapeHtml(alerta.producto)} (${escapeHtml(alerta.talla)}) con ${stockAlerta} ${udSingularPlural}.</p>
                                <small>Stock crítico en ${escapeHtml(alerta.tienda || 'sucursal')}</small>
                            </div>
                        </div>
                    `);
                }

                timelineEl.innerHTML = itemsAct.length > 0
                    ? itemsAct.join('')
                    : '<div class="text-muted small py-2">Sin actividad reciente registrada.</div>';
            }
        } catch (_) {}
    };

    setInterval(actualizarDashboard, intervaloMs);
});