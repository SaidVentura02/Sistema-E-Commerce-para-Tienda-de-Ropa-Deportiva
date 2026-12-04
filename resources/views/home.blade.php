@extends('layouts.tienda')

@section('titulo', 'Inicio | Sport Center')

@section('content')

<div class="sc-home">

    @php
        $bloquesDisciplinas = [
            [
                'bg' => 'linear-gradient(160deg, #0f172a 0%, #1e3a8a 100%)',
                'icon' => 'bi-trophy-fill',
                'sub' => 'Botines, camisolas oficiales y balones de competición.',
            ],
            [
                'bg' => 'linear-gradient(160deg, #111827 0%, #991b1b 100%)',
                'icon' => 'bi-lightning-charge-fill',
                'sub' => 'Amortiguación ultraligera para romper tus tiempos.',
            ],
            [
                'bg' => 'linear-gradient(160deg, #18181b 0%, #b45309 100%)',
                'icon' => 'bi-dribbble',
                'sub' => 'Tracción explosiva y control total en la duela.',
            ],
            [
                'bg' => 'linear-gradient(160deg, #090d16 0%, #14532d 100%)',
                'icon' => 'bi-activity',
                'sub' => 'Prendas transpirables diseñadas para máxima intensidad.',
            ],
        ];
    @endphp

    {{-- 1. HERO EDITORIAL DE ALTO CONTRASTE --}}
    <header class="sc-hero">
        <div class="container px-4 px-lg-5 pb-3">
            <div class="col-lg-8">
                <span class="sc-hero-eyebrow">Nueva Temporada 2026</span><br>
                <h1 class="sc-hero-title">ENTRENA SIN LÍMITES</h1>

                <div class="mb-2">
                    <span class="sc-hero-box fs-6">EQUIPAMIENTO DE ALTO RENDIMIENTO</span>
                </div>
                <div class="mb-4">
                    <span class="sc-hero-subbox">
                        Ropa, calzado y accesorios originales con envío rápido a todo Honduras.
                    </span>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('catalogo.index', ['genero' => 'Hombre']) }}" class="sc-btn-white">
                        HOMBRE <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="{{ route('catalogo.index', ['genero' => 'Mujer']) }}" class="sc-btn-white">
                        MUJER <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="{{ route('catalogo.index') }}" class="sc-btn-white">
                        VER TODO <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    {{-- 2. COMPRA POR DISCIPLINA (ESTILO "SHOP THE LATEST DROPS") --}}
    <section class="py-5" id="disciplinas">
        <div class="container px-4 px-lg-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="sc-section-title mb-0">EXPLORA POR DISCIPLINA</h2>
                <a href="{{ route('catalogo.index') }}" class="sc-shop-link">VER TODO</a>
            </div>

            <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                @foreach ($disciplinas as $disciplina)
                    @php
                        $bloque = $bloquesDisciplinas[$loop->index % count($bloquesDisciplinas)];
                    @endphp
                    <div class="col">
                        <a href="{{ route('catalogo.index', ['disciplina' => $disciplina->nombre]) }}" class="sc-drop-card">
                            <div class="sc-drop-media">
                                <div class="sc-drop-media-inner" style="background: {{ $bloque['bg'] }};">
                                    <span class="badge bg-white text-dark rounded-0 fw-bold align-self-start" style="letter-spacing: 0.08em;">
                                        SPORT CENTER
                                    </span>
                                    <i class="bi {{ $bloque['icon'] }} sc-drop-watermark"></i>
                                    <div>
                                        <div class="sc-drop-name">
                                            {{ $disciplina->nombre }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <h3 class="sc-drop-title">{{ $disciplina->nombre }}</h3>
                            <p class="sc-drop-desc">{{ $bloque['sub'] }}</p>
                            <span class="sc-shop-link">COMPRAR AHORA</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. NOVEDADES (TARJETAS MINIMALISTAS CON FONDO GRIS CLARO #ECEFF1) --}}
    <section class="py-5 border-top" id="novedades">
        <div class="container px-4 px-lg-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="sc-tab active">Novedades</span>
                    <a href="#ofertas" class="sc-tab">Ofertas</a>
                    <a href="{{ route('catalogo.index') }}" class="sc-tab">Catálogo completo</a>
                </div>
                <a href="{{ route('catalogo.index') }}" class="sc-shop-link">VER TODO</a>
            </div>

            <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-4">
                @foreach ($novedades as $producto)
                    <div class="col">
                        <div class="sc-product-card">
                            <a href="{{ route('productos.show', $producto->id) }}" class="sc-product-img-wrap d-block">
                                <span class="sc-tag-badge">Nuevo</span>
                                @if ($producto->imagenPrincipal && file_exists(public_path($producto->imagenPrincipal->ruta)))
                                    <img src="{{ asset($producto->imagenPrincipal->ruta) }}" alt="{{ $producto->nombre }}">
                                @elseif (file_exists(public_path('img/productos/no-disponible.jpg')))
                                    <img src="{{ asset('img/productos/no-disponible.jpg') }}" alt="Imagen no disponible" style="object-fit: contain; padding: 1.5rem;">
                                @else
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary">
                                        <i class="bi bi-bag fs-1"></i>
                                    </div>
                                @endif
                            </a>

                            <div class="sc-product-body">
                                @if ($producto->precio_oferta)
                                    <div class="sc-price-sale">L {{ number_format($producto->precio_oferta, 2) }}</div>
                                    <div class="sc-price-old text-decoration-line-through">
                                        L {{ number_format($producto->precio, 2) }} Precio original
                                    </div>
                                @else
                                    <div class="sc-price-now">L {{ number_format($producto->precio, 2) }}</div>
                                @endif

                                <a href="{{ route('productos.show', $producto->id) }}" class="sc-product-name">
                                    {{ $producto->nombre }}
                                </a>
                                <div class="sc-product-meta mb-3">Performance · Tallas disponibles</div>

                                <a href="{{ route('productos.show', $producto->id) }}" class="sc-shop-link mt-auto align-self-start">
                                    VER PRODUCTO
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. OFERTAS DESTACADAS (ESTILO REBAJAS CON % DE DESCUENTO EN ROJO) --}}
    <section class="py-5 border-top" id="ofertas">
        <div class="container px-4 px-lg-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="sc-section-title mb-0">OFERTAS DE TEMPORADA</h2>
                <a href="{{ route('catalogo.index', ['ofertas' => 1]) }}" class="sc-shop-link">VER OFERTAS</a>
            </div>

            <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-4">
                @foreach ($ofertas as $producto)
                    @php
                        $descuento = ($producto->precio > 0 && $producto->precio_oferta < $producto->precio)
                            ? round((($producto->precio - $producto->precio_oferta) / $producto->precio) * 100)
                            : null;
                    @endphp
                    <div class="col">
                        <div class="sc-product-card">
                            <a href="{{ route('productos.show', $producto->id) }}" class="sc-product-img-wrap d-block">
                                <span class="sc-tag-badge text-danger">
                                    {{ $descuento ? "-{$descuento}%" : 'Oferta' }}
                                </span>
                                @if ($producto->imagenPrincipal && file_exists(public_path($producto->imagenPrincipal->ruta)))
                                    <img src="{{ asset($producto->imagenPrincipal->ruta) }}" alt="{{ $producto->nombre }}">
                                @elseif (file_exists(public_path('img/productos/no-disponible.jpg')))
                                    <img src="{{ asset('img/productos/no-disponible.jpg') }}" alt="Imagen no disponible" style="object-fit: contain; padding: 1.5rem;">
                                @else
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary">
                                        <i class="bi bi-bag fs-1"></i>
                                    </div>
                                @endif
                            </a>

                            <div class="sc-product-body">
                                <div class="sc-price-sale">L {{ number_format($producto->precio_oferta, 2) }}</div>
                                <div class="sc-price-old">
                                    <span class="text-decoration-line-through">L {{ number_format($producto->precio, 2) }}</span>
                                    @if($descuento)
                                        <span class="ms-1">-{{ $descuento }}%</span>
                                    @endif
                                </div>

                                <a href="{{ route('productos.show', $producto->id) }}" class="sc-product-name">
                                    {{ $producto->nombre }}
                                </a>
                                <div class="sc-product-meta mb-3">Unidades limitadas</div>

                                <a href="{{ route('productos.show', $producto->id) }}" class="sc-shop-link mt-auto align-self-start">
                                    COMPRAR AHORA
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. BLOQUE MANIFIESTO DE MARCA NEGRO PURO (ESTILO ADIDAS) --}}
    <section class="sc-manifesto py-5">
        <div class="container px-4 px-lg-5 py-3">
            <div class="mx-auto text-center" style="max-width: 760px;">
                <h2 class="text-uppercase mb-4">
                    SPORT CENTER HONDURAS
                </h2>
                <p class="mb-3">
                    Equípate para tu deporte favorito con calzado y ropa deportiva para hombre y mujer. Desde running y fútbol hasta gimnasio y basketball, cada prenda y cada par de tenis están seleccionados para acompañarte bajo presión y ayudarte a superar tus límites.
                </p>
                <p class="mb-4">
                    Compra en línea con inventario actualizado en tiempo real en nuestras sedes de Tegucigalpa, San Pedro Sula y La Ceiba, con entrega rápida a domicilio y facturación autorizada.
                </p>
                <div class="fw-black text-uppercase" style="font-weight: 900; letter-spacing: 0.14em; font-size: 1.1rem;">
                    <i class="bi bi-lightning-charge-fill me-1"></i> SPORT CENTER
                </div>
            </div>
        </div>
    </section>

</div>

@endsection