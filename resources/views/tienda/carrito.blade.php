@extends('layouts.tienda')

@section('titulo', 'Tu carrito | Sport Center')

@push('styles')
    <link href="{{ asset('css/carrito.css') }}" rel="stylesheet">
@endpush

@section('content')

<div class="container px-4 px-lg-5 py-4 py-lg-5 sc-cart-page"
     id="appCarritoPage"
     data-csrf="{{ csrf_token() }}"
     data-url-actualizar="{{ route('carrito.actualizar') }}"
     data-url-vaciar="{{ route('carrito.vaciar') }}">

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
                TOTAL (<span id="cart-total-unidades">{{ $resumen['unidades'] }}</span> artículos) <strong id="cart-total-superior">L {{ number_format($resumen['total'], 2) }}</strong>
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

            @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
            <div class="mb-3"><a class="btn btn-outline-dark rounded-0" href="{{ route('apartados.index') }}">Mis apartados (48 horas)</a></div>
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
                                            <strong class="fs-6 d-block cart-item-total" style="color: #e32b2b;">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</strong>
                                            <small class="text-decoration-line-through text-muted cart-item-original">L {{ number_format($item['precio_original'] * $item['cantidad'], 2) }}</small>
                                        @else
                                            <strong class="fs-6 cart-item-total">L {{ number_format($item['precio'] * $item['cantidad'], 2) }}</strong>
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
                                    <form method="POST" action="{{ route('apartados.carrito', $item['variante_id']) }}" class="m-0">@csrf<button class="btn btn-link text-dark p-0 small fw-bold" type="submit">Apartar</button></form>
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
                    <span><span id="cart-resumen-unidades">{{ $resumen['unidades'] }}</span> artículos</span>
                    <span id="cart-resumen-subtotal">L {{ number_format($resumen['subtotal'], 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2" style="font-size: 15px;">
                    <span>ISV (15%)</span>
                    <span id="cart-resumen-isv">L {{ number_format($resumen['isv'], 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-3" style="font-size: 15px;">
                    <span>Envío</span>
                    @if (isset($resumen['envio']) && (float) $resumen['envio'] > 0)
                        <span class="fw-bold" id="cart-resumen-envio">L {{ number_format($resumen['envio'], 2) }}</span>
                    @else
                        <span class="text-muted small text-uppercase fw-bold" id="cart-resumen-envio" style="letter-spacing: 0.05em;">
                            Por calcular
                        </span>
                    @endif
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-baseline mb-4">
                    <span class="fw-bold text-uppercase">Total</span>
                    <strong class="fs-4" id="cart-resumen-total">L {{ number_format($resumen['total'], 2) }}</strong>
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

@push('scripts')
    <script src="{{ asset('js/carrito-page.js') }}"></script>
@endpush

@endsection
