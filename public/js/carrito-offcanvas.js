window.sincronizarCarritoUI = function (carrito, resumen) {
    const badge = document.getElementById('navbar-carrito-badge');
    const label = document.getElementById('drawer-articulos-label');
    const list = document.getElementById('drawer-list');
    const empty = document.getElementById('drawer-empty');
    const subtotalEl = document.getElementById('drawer-subtotal');
    const checkoutBtn = document.getElementById('drawer-checkout');

    const unidades = resumen?.unidades ?? 0;
    const subtotal = Number(resumen?.subtotal ?? 0);

    if (badge) badge.textContent = unidades;
    if (label) label.textContent = `${unidades} ${unidades === 1 ? 'artículo' : 'artículos'} en tu compra`;
    if (subtotalEl) {
        subtotalEl.textContent = `L ${subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }

    if (!list || !empty) return;

    if (!carrito || carrito.length === 0) {
        list.innerHTML = '';
        list.classList.add('d-none');
        empty.classList.remove('d-none');
        if (checkoutBtn) checkoutBtn.classList.add('d-none');
        return;
    }

    empty.classList.add('d-none');
    list.classList.remove('d-none');
    if (checkoutBtn) checkoutBtn.classList.remove('d-none');

    list.innerHTML = carrito.map(item => {
        const totalItem = Number(item.precio) * Number(item.cantidad);
        const tieneOferta = item.precio_original && Number(item.precio_original) > Number(item.precio);
        const totalOriginal = tieneOferta ? Number(item.precio_original) * Number(item.cantidad) : 0;

        const detalleUnitario = tieneOferta
            ? `<span style="color: #e32b2b; font-weight: 700;">L ${Number(item.precio).toFixed(2)}</span>
               <span class="text-decoration-line-through ms-1">L ${Number(item.precio_original).toFixed(2)}</span>`
            : `L ${Number(item.precio).toFixed(2)}`;

        const bloqueTotal = tieneOferta
            ? `<strong class="d-block" style="color: #e32b2b;">L ${totalItem.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
               <small class="text-decoration-line-through text-muted d-block">L ${totalOriginal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</small>`
            : `<strong class="d-block">L ${totalItem.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>`;

        return `
            <div class="carrito-drawer-item">
                <div>
                    <strong class="carrito-drawer-item-title d-block">${item.nombre}</strong>
                    <small class="d-block text-muted">Talla: ${item.talla} · Color: ${item.color}</small>
                    <small class="d-block text-muted">Cant: ${item.cantidad} × ${detalleUnitario}</small>
                    ${item.tienda_nombre ? `<small class="d-block text-muted"><i class="bi bi-shop me-1"></i>${item.tienda_nombre}</small>` : ''}
                </div>
                <div class="text-end">
                    ${bloqueTotal}
                    <button type="button" class="btn btn-sm btn-link text-dark fw-bold text-uppercase p-0 mt-1 btn-drawer-quitar" style="font-size: 12px;" data-id="${item.variante_id}">
                        Quitar
                    </button>
                </div>
            </div>
        `;
    }).join('');
};

document.addEventListener('click', async (e) => {
    const btnQuitar = e.target.closest('.btn-drawer-quitar');
    if (!btnQuitar) return;

    const drawer = document.getElementById('carritoOffcanvas');
    const csrfToken = drawer?.dataset?.csrf
        || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || '';

    const id = btnQuitar.dataset.id;
    try {
        const resp = await fetch(`/carrito/eliminar/${id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        });
        const data = await resp.json();
        if (resp.ok && data.ok) {
            window.sincronizarCarritoUI(data.carrito, data.resumen);
            document.dispatchEvent(new CustomEvent('carrito:actualizado', {detail: data}));
        }
    } catch (_) {}
});