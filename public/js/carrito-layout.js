window.actualizarContadorCarrito = function (total) {
    const badge = document.getElementById('navbar-carrito-badge');
    if (badge && typeof total !== 'undefined') {
        badge.textContent = total;
    }
};

window.sincronizarCarritoOffcanvas = function (data, abrirPanel = true) {
    if (!data || !data.resumen) return;

    const items = Array.isArray(data.carrito) ? data.carrito : [];
    const units = Number(data.resumen.unidades || 0);
    const subtotal = Number(data.resumen.subtotal || 0);
    const formatter = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const fallbackImg = document.body?.dataset?.carritoFallbackImg || '/img/productos/no-disponible.jpg';

    window.actualizarContadorCarrito(units);
    document.querySelectorAll('[data-cart-count]').forEach(el => { el.textContent = units; });

    const list = document.getElementById('drawer-list');
    if (list) {
        list.replaceChildren();
        items.forEach(item => {
            const card = document.createElement('article');
            card.className = 'drawer-product';

            const imageBox = document.createElement('div');
            imageBox.className = 'drawer-product-img';
            const img = document.createElement('img');
            img.src = item.imagen || fallbackImg;
            img.alt = item.nombre;
            img.style.objectFit = 'contain';
            img.addEventListener('error', () => {
                imageBox.replaceChildren();
                const fallback = document.createElement('i');
                fallback.className = 'bi bi-bag';
                imageBox.appendChild(fallback);
            });
            imageBox.appendChild(img);
            card.appendChild(imageBox);

            const info = document.createElement('div');
            const cat = document.createElement('span');
            cat.className = 'drawer-product-category';
            cat.textContent = item.categoria || 'Deportivo';

            const title = document.createElement('h3');
            title.textContent = item.nombre;

            const meta = document.createElement('p');
            meta.className = 'drawer-product-meta';
            meta.textContent = `Talla ${item.talla} · ${item.color} · ${item.tienda_nombre || ''}`;

            const price = document.createElement('div');
            price.className = 'drawer-product-price';
            price.textContent = 'L ' + formatter.format(Number(item.precio) * Number(item.cantidad));

            const qtyText = document.createElement('div');
            qtyText.className = 'small text-muted mt-1';
            qtyText.textContent = `Cantidad: ${item.cantidad}`;

            info.append(cat, title, meta, price, qtyText);
            card.appendChild(info);
            list.appendChild(card);
        });
    }

    const labelArt = document.getElementById('drawer-articulos-label');
    if (labelArt) {
        labelArt.textContent = `${units} ${units === 1 ? 'artículo' : 'artículos'} en tu compra`;
    }

    const labelSub = document.getElementById('drawer-subtotal');
    if (labelSub) {
        labelSub.textContent = 'L ' + formatter.format(subtotal);
    }

    const emptyBox = document.getElementById('drawer-empty');
    if (emptyBox) {
        emptyBox.classList.toggle('d-none', items.length !== 0);
    }

    const sucursalesBox = document.getElementById('drawer-sucursales');
    if (sucursalesBox) {
        const tiendasUnicas = new Set(items.map(i => i.tienda_id));
        sucursalesBox.classList.toggle('d-none', tiendasUnicas.size <= 1);
    }

    const checkoutBtn = document.getElementById('drawer-checkout');
    if (checkoutBtn) {
        checkoutBtn.setAttribute('aria-disabled', items.length === 0 ? 'true' : 'false');
        checkoutBtn.tabIndex = items.length === 0 ? -1 : 0;
    }

    const panel = document.getElementById('carritoOffcanvas');
    if (abrirPanel && panel && window.bootstrap) {
        bootstrap.Offcanvas.getOrCreateInstance(panel).show();
    }
};