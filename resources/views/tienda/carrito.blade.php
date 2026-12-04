@extends('layouts.tienda')

@section('titulo', 'Tu carrito | Sport Center')

@section('content')

<style>
    .sc-cart-page {
        font-family: 'AdihausDIN', 'Barlow', Helvetica, Arial, sans-serif;
        color: #000;
    }
    .sc-cart-title {
        font-family: 'adidasFG', 'Barlow Condensed', 'Arial Narrow', sans-serif;
        font-weight: 700;
        font-size: 38px;
        line-height: 40px;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: #000;
    }
    .sc-step-bar {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }
    .sc-step-bar .current {
        background: #000;
        color: #fff;
        font-weight: 700;
        padding: 4px 10px;
    }
    .sc-cart-item {
        display: flex;
        gap: 1.25rem;
        border: 1px solid #d3d7da;
        background: #fff;
        padding: 1rem;
        margin-bottom: 1rem;
        transition: border-color 0.15s ease;
    }
    .sc-cart-item:hover {
        border-color: #000;
    }
    .sc-cart-thumb {
        width: 120px;
        height: 120px;
        background: #eceff1;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .sc-cart-thumb img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 0.5rem;
    }
    .sc-qty-mini {
        display: inline-flex;
        border: 1px solid #000;
        height: 36px;
    }
    .sc-qty-mini button {
        width: 36px;
        border: 0;
        background: #fff;
        color: #000;
        font-weight: 700;
    }
    .sc-qty-mini button:hover {
        background: #eceff1;
    }
    .sc-qty-mini output {
        width: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
    }
    .sc-summary-box {
        border: 1px solid #d3d7da;
        background: #fff;
        padding: 1.5rem;
    }
    .sc-summary-heading {
        font-family: 'adidasFG', 'Barlow Condensed', 'Arial Narrow', sans-serif;
        font-weight: 700;
        font-size: 24px;
        letter-spacing: 2px;
        text-transform: uppercase;
    }
    .sc-checkout-cta {
        background: #000;
        color: #fff;
        border: 1px solid #000;
        border-radius: 0;
        height: 50px;
        font-weight: 700;
        font-size: 15px;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 20px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .sc-checkout-cta:hover {
        background: #fff;
        color: #000;
    }
</style>

<div class="container px-4 px-lg-5 py-4 py-lg-5 sc-cart-page">

    @if (session('error'))
        <div class="alert alert-warning rounded-0 border-dark">{{ session('error') }}</div>
    @endif
    @if (session('success'))
        <div class="alert alert-dark rounded-0">{{ session('success') }}</div>
    @endif

    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 pb-4 mb-4 border-bottom">
        <div>
            <div class="text-uppercase small fw-bold mb-1" style="letter-spacing: 0.12em; color: #767677;">
                1. Carrito de compras
            </div>
            <h1 class="sc-cart-title mb-1">TU CARRITO</h1>
            <p class="mb-0" style="font-size: 15px;">
                TOTAL ({{ $resumen['unidades'] }} artículos) <strong>L {{ number_format($resumen['total'], 2) }}</strong>
            </p>
        </div>

        <div class="sc-step-bar">
            <span class="current">1. Carrito</span>
            <i class="bi bi-arrow-right"></i>
            <span>2. Datos</span>
            <i class="bi bi-arrow-right"></i>
            <span>3. Pago</span>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <section class="col-lg-8" aria-label="Artículos del carrito">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-uppercase fw-bold small" style="letter-spacing: 0.08em;">
                    Mis productos (<span id="item-label">{{ $resumen['unidades'] }}</span>)
                </span>
                @if (count($carrito) > 0)
                    <button id="clear-cart" class="btn btn-link text-dark p-0 fw-bold small text-uppercase" type="button">
                        <i class="bi bi-trash3 me-1"></i> Vaciar carrito
                    </button>
                @endif
            </div>

            <div id="cart-list">
                @forelse ($carrito as $item)
                    @php
                        $tieneOferta = !empty($item['precio_original']) && $item['precio_original'] > $item['precio'];
                    @endphp
                    <article class="sc-cart-item" data-variante="{{ $item['variante_id'] }}">
                        <div class="sc-cart-thumb">
                            <img src="{{ $item['imagen'] }}" alt="{{ $item['nombre'] }}" onerror="this.style.display='none';">
                        </div>

                        <div class="flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <h3 class="h6 fw-bold text-uppercase mb-1">
                                            {{ $item['nombre'] }}
                                            @if ($tieneOferta)
                                                <span class="badge rounded-0 ms-1" style="background-color: #e32b2b; font-size: 10px; letter-spacing: 0.06em;">OFERTA</span>
                                            @endif
                                        </h3>
                                    </div>
                                    <div class="text-end">
                                        @if ($tieneOferta)
                                            <strong class="fs-6 d-block" style="color: #e32b2b;">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</strong>
                                            <small class="text-decoration-line-through text-muted">L {{ number_format($item['precio_original'] * $item['cantidad'], 2) }}</small>
                                        @else
                                            <strong class="fs-6">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</strong>
                                        @endif
                                    </div>
                                </div>
                                <div class="small text-muted mb-1">{{ $item['categoria'] }}</div>
                                <div class="small mb-1">Talla: <strong>{{ $item['talla'] }}</strong> · Color: <strong>{{ $item['color'] }}</strong></div>
                                <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $item['tienda_nombre'] }}</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                <div class="sc-qty-mini">
                                    <button type="button" class="minus" data-id="{{ $item['variante_id'] }}" data-qty="{{ $item['cantidad'] - 1 }}">−</button>
                                    <output>{{ $item['cantidad'] }}</output>
                                    <button type="button" class="plus" data-id="{{ $item['variante_id'] }}" data-qty="{{ $item['cantidad'] + 1 }}">+</button>
                                </div>

                                <div class="d-flex align-items-center gap-3">
                                    <span class="small text-muted">
                                        @if ($tieneOferta)
                                            <span style="color: #e32b2b; font-weight: 700;">L {{ number_format($item['precio'], 2) }}</span>
                                            <span class="text-decoration-line-through ms-1">L {{ number_format($item['precio_original'], 2) }}</span> c/u
                                        @else
                                            L {{ number_format($item['precio'], 2) }} c/u
                                        @endif
                                    </span>
                                    <button class="remove-item btn btn-link text-dark p-0 small text-uppercase fw-bold" type="button" data-id="{{ $item['variante_id'] }}">
                                        Eliminar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div id="empty-cart" class="border p-5 text-center" style="background: #eceff1;">
                        <i class="bi bi-bag-x display-4 d-block mb-3"></i>
                        <h3 class="sc-summary-heading mb-2">TU CARRITO ESTÁ VACÍO</h3>
                        <p class="text-muted mb-4">Una vez que agregues algo a tu carrito, aparecerá aquí.</p>
                        <a href="{{ route('catalogo.index') }}" class="sc-checkout-cta d-inline-flex" style="width: auto; gap: 16px;">
                            <span>Explorar catálogo</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                @endforelse
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top small">
                <a href="{{ route('catalogo.index') }}" class="text-dark fw-bold text-uppercase">
                    <i class="bi bi-arrow-left me-1"></i> Seguir comprando
                </a>
                <span class="text-muted"><i class="bi bi-shield-check me-1"></i> Compra protegida · Facturación SAR</span>
            </div>
        </section>

        <aside class="col-lg-4" aria-label="Resumen de compra">
            <div class="sc-summary-box">
                <h2 class="sc-summary-heading mb-4">RESUMEN DEL PEDIDO</h2>

                <div class="d-flex justify-content-between mb-2" style="font-size: 15px;">
                    <span>{{ $resumen['unidades'] }} artículos</span>
                    <span>L {{ number_format($resumen['subtotal'], 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2" style="font-size: 15px;">
                    <span>ISV (15%)</span>
                    <span>L {{ number_format($resumen['isv'], 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-3" style="font-size: 15px;">
                    <span>Envío</span>
                    <span class="fw-bold text-uppercase">Gratis</span>
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-baseline mb-4">
                    <span class="fw-bold text-uppercase">Total</span>
                    <strong class="fs-4">L {{ number_format($resumen['total'], 2) }}</strong>
                </div>

                @if (count($carrito) > 0)
                    <a href="{{ route('checkout.index') }}" class="sc-checkout-cta">
                        <span>Ir a pagar</span>
                        <i class="bi bi-arrow-right fs-5"></i>
                    </a>
                @endif
            </div>
        </aside>
    </div>

</div>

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

@endsection