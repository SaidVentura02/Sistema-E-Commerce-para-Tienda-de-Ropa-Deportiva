<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi carrito | Tienda deportiva</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="{{ asset('css/carrito.css') }}" rel="stylesheet">
  <link href="{{ asset('css/carrito-offcanvas.css') }}" rel="stylesheet">
</head>
<body>
<header class="site-header">
  <div class="container-xl d-flex align-items-center justify-content-between header-inner">
    <a class="brand" href="{{ route('inicio') }}"><span class="brand-symbol"><i class="bi bi-lightning-charge-fill"></i></span><span>TIENDA <strong>DEPORTIVA</strong><small>MOVE YOUR WORLD</small></span></a>
    <nav class="main-nav d-none d-lg-flex" aria-label="Navegación principal">
      <a href="{{ route('inicio') }}">Inicio</a>
      <a href="{{ route('factura.sar') }}">Facturas SAR</a>
    </nav>
    <div class="header-actions">
      <span class="header-icon cart-circle" title="Carrito"><i class="bi bi-bag"></i><b id="mini-count">{{ $resumen['unidades'] }}</b></span>
    </div>
  </div>
</header>

<div class="promo-strip"><div class="container-xl"><i class="bi bi-truck"></i> ENVÍOS A TODO HONDURAS <span>•</span> COMPRA SEGURA <span>•</span> RETIRO EN TIENDA</div></div>

<main class="container-xl py-4 py-lg-5">
  @if (session('error'))
    <div class="alert alert-warning">{{ session('error') }}</div>
  @endif

  <div class="breadcrumb-line"><a href="{{ route('inicio') }}">Inicio</a><i class="bi bi-chevron-right"></i><span>Carrito</span></div>
  <div class="page-heading d-flex justify-content-between align-items-end flex-wrap gap-2">
    <div>
      <div class="eyebrow"><span></span> TU PRÓXIMA META COMIENZA AQUÍ</div>
      <h1>Tu carrito<span class="green-dot">.</span></h1>
      <p>Revisa tus artículos antes de continuar con tu compra.</p>
    </div>
    <div class="step-indicator"><span class="current">1. Carrito</span><i class="bi bi-arrow-right"></i><span>2. Datos</span><i class="bi bi-arrow-right"></i><span>3. Pago</span></div>
  </div>

  <div class="row g-4 align-items-start">
    <section class="col-lg-8" aria-label="Artículos del carrito">
      <div class="cart-panel">
        <div class="panel-heading d-flex align-items-center justify-content-between">
          <h2>Mis productos <span id="item-label">{{ $resumen['unidades'] }} artículos</span></h2>
          @if (count($carrito) > 0)
            <button id="clear-cart" class="text-action" type="button"><i class="bi bi-trash3"></i> Vaciar carrito</button>
          @endif
        </div>

        <div id="cart-list">
          @forelse ($carrito as $item)
            <article class="cart-item" data-variante="{{ $item['variante_id'] }}">
              <div class="item-img">
                <img src="{{ $item['imagen'] }}" alt="{{ $item['nombre'] }}" onerror="this.style.display='none';this.parentElement.classList.add('image-fallback')">
                <i class="bi bi-bag fallback-icon"></i>
              </div>
              <div class="item-info">
                <span class="item-category">{{ $item['categoria'] }}</span>
                <h3>{{ $item['nombre'] }}</h3>
                <p>Talla {{ $item['talla'] }} <span>•</span> {{ $item['color'] }}</p>
                <div class="store-label"><i class="bi bi-geo-alt"></i> {{ $item['tienda_nombre'] }}</div>
                <button class="remove-item" type="button" data-id="{{ $item['variante_id'] }}"><i class="bi bi-x-circle"></i> Eliminar</button>
              </div>
              <div class="item-controls">
                <strong class="item-total">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</strong>
                <span class="unit-price">L {{ number_format($item['precio'], 2) }} c/u</span>
                <div class="quantity">
                  <button type="button" class="minus" data-id="{{ $item['variante_id'] }}" data-qty="{{ $item['cantidad'] - 1 }}">−</button>
                  <output>{{ $item['cantidad'] }}</output>
                  <button type="button" class="plus" data-id="{{ $item['variante_id'] }}" data-qty="{{ $item['cantidad'] + 1 }}">+</button>
                </div>
              </div>
            </article>
          @empty
            <div id="empty-cart" class="empty-cart">
              <i class="bi bi-bag-x"></i>
              <h3>Tu carrito está vacío</h3>
              <p>Explora los productos y encuentra tu próxima prenda favorita.</p>
            </div>
          @endforelse
        </div>

        <div class="cart-footer">
          <a href="{{ route('inicio') }}" class="continue-link"><i class="bi bi-arrow-left"></i> Seguir comprando</a>
          <span><i class="bi bi-shield-check"></i> Compra protegida</span>
        </div>
      </div>
    </section>

    <aside class="col-lg-4" aria-label="Resumen de compra">
      <div class="summary-card">
        <div class="summary-title"><i class="bi bi-receipt"></i><h2>Resumen de compra</h2></div>
        <div class="summary-row"><span>Subtotal ({{ $resumen['unidades'] }} unidades)</span><strong>L {{ number_format($resumen['subtotal'], 2) }}</strong></div>
        <div class="summary-row"><span>ISV (15%)</span><strong>L {{ number_format($resumen['isv'], 2) }}</strong></div>
        <div class="summary-divider"></div>
        <div class="summary-total"><span>Total estimado</span><strong>L {{ number_format($resumen['total'], 2) }}</strong></div>
        @if (count($carrito) > 0)
          <a href="{{ route('checkout.index') }}" class="checkout-btn text-decoration-none d-flex justify-content-center align-items-center mt-3">
            Continuar con mi compra <i class="bi bi-arrow-right ms-2"></i>
          </a>
        @endif
      </div>
    </aside>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrf = '{{ csrf_token() }}';

document.querySelectorAll('.minus, .plus').forEach(btn => {
    btn.addEventListener('click', async () => {
        const id = btn.dataset.id;
        const qty = parseInt(btn.dataset.qty, 10);
        if (qty <= 0) {
            await fetch(`/carrito/eliminar/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
            location.reload();
            return;
        }
        const resp = await fetch("{{ route('carrito.actualizar') }}", {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ variante_id: id, cantidad: qty })
        });
        const data = await resp.json();
        if (!resp.ok || !data.ok) {
            alert(data.mensaje || 'No se pudo actualizar la cantidad.');
            return;
        }
        location.reload();
    });
});

document.querySelectorAll('.remove-item').forEach(btn => {
    btn.addEventListener('click', async () => {
        await fetch(`/carrito/eliminar/${btn.dataset.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        location.reload();
    });
});

document.getElementById('clear-cart')?.addEventListener('click', async () => {
    await fetch("{{ route('carrito.vaciar') }}", { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
    location.reload();
});
</script>
</body>
</html>