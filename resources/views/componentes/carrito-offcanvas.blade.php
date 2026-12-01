@php
    $carritoItems = collect(session('carrito', []));
    $totalArticulos = $carritoItems->sum('cantidad');
    $subtotalDrawer = $carritoItems->sum(fn ($item) => $item['precio'] * $item['cantidad']);
@endphp

<div class="offcanvas offcanvas-end carrito-drawer" tabindex="-1" id="carritoOffcanvas" aria-labelledby="carritoOffcanvasTitulo">
  <div class="offcanvas-header carrito-drawer-header">
    <div>
      <span class="carrito-kicker">TU EQUIPO, TU META</span>
      <h2 class="offcanvas-title" id="carritoOffcanvasTitulo">Mi carrito <span class="carrito-acento">.</span></h2>
      <p class="carrito-subtitulo" id="drawer-articulos-label">
        {{ $totalArticulos }} {{ $totalArticulos === 1 ? 'artículo' : 'artículos' }} en tu compra
      </p>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar carrito"></button>
  </div>

  <div class="carrito-envio">
    <i class="bi bi-truck"></i><span>Entrega a domicilio o retiro en sucursal</span>
  </div>

  <div class="offcanvas-body carrito-drawer-body">
    <div id="drawer-list" class="{{ $carritoItems->isEmpty() ? 'd-none' : '' }}" aria-live="polite">
      @foreach ($carritoItems as $varianteId => $item)
        <div class="d-flex justify-content-between align-items-start gap-2 border-bottom border-secondary-subtle pb-2 mb-2">
          <div>
            <strong class="d-block">{{ $item['nombre'] }}</strong>
            <small class="d-block opacity-75">
              Talla: {{ $item['talla'] }} · Color: {{ $item['color'] }}
            </small>
            <small class="d-block opacity-75">
              Cant: {{ $item['cantidad'] }} × L {{ number_format($item['precio'], 2) }}
            </small>
            @if (!empty($item['tienda_nombre']))
              <small class="d-block opacity-75"><i class="bi bi-shop me-1"></i>{{ $item['tienda_nombre'] }}</small>
            @endif
          </div>
          <div class="text-end">
            <strong class="d-block">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</strong>
            <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none mt-1 btn-drawer-quitar" data-id="{{ $varianteId }}">
              <i class="bi bi-trash"></i> Quitar
            </button>
          </div>
        </div>
      @endforeach
    </div>

    <div id="drawer-empty" class="carrito-drawer-empty {{ $carritoItems->isNotEmpty() ? 'd-none' : '' }}">
      <i class="bi bi-bag-x"></i>
      <h3>Tu carrito está vacío</h3>
      <p>Agrega artículos para comenzar tu compra.</p>
    </div>

    <div class="carrito-sucursales" id="drawer-sucursales">
      <i class="bi bi-shop"></i><span>Tu compra puede dividirse en pedidos por sucursal.</span>
    </div>
  </div>

  <div class="carrito-drawer-footer">
    <div class="carrito-drawer-total">
      <span>Subtotal de productos</span>
      <strong id="drawer-subtotal">L {{ number_format($subtotalDrawer, 2) }}</strong>
    </div>
    <p>Impuestos y descuentos se confirman en checkout.</p>
    <a href="{{ route('carrito.index') }}" class="carrito-drawer-btn carrito-drawer-btn-primary">
      <i class="bi bi-bag-check"></i> Ver carrito completo <i class="bi bi-arrow-right"></i>
    </a>
    <a href="{{ route('checkout.index') }}" id="drawer-checkout" class="carrito-drawer-btn carrito-drawer-btn-dark {{ $carritoItems->isEmpty() ? 'd-none' : '' }}">
      Continuar al checkout <i class="bi bi-arrow-right"></i>
    </a>
  </div>
</div>

<script>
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
    if (subtotalEl) subtotalEl.textContent = `L ${subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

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
        return `
            <div class="d-flex justify-content-between align-items-start gap-2 border-bottom border-secondary-subtle pb-2 mb-2">
                <div>
                    <strong class="d-block">${item.nombre}</strong>
                    <small class="d-block opacity-75">Talla: ${item.talla} · Color: ${item.color}</small>
                    <small class="d-block opacity-75">Cant: ${item.cantidad} × L ${Number(item.precio).toFixed(2)}</small>
                    ${item.tienda_nombre ? `<small class="d-block opacity-75"><i class="bi bi-shop me-1"></i>${item.tienda_nombre}</small>` : ''}
                </div>
                <div class="text-end">
                    <strong class="d-block">L ${totalItem.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none mt-1 btn-drawer-quitar" data-id="${item.variante_id}">
                        <i class="bi bi-trash"></i> Quitar
                    </button>
                </div>
            </div>
        `;
    }).join('');
};

document.addEventListener('click', async (e) => {
    const btnQuitar = e.target.closest('.btn-drawer-quitar');
    if (!btnQuitar) return;

    const id = btnQuitar.dataset.id;
    try {
        const resp = await fetch(`/carrito/eliminar/${id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });
        const data = await resp.json();
        if (resp.ok && data.ok) {
            window.sincronizarCarritoUI(data.carrito, data.resumen);
        }
    } catch (_) {}
});
</script>