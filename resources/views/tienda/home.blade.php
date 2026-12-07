@extends('layouts.tienda')

@section('titulo', 'Sport Center | Tienda Oficial')

@section('content')
<link href="{{ asset('css/inicio-cards.css') }}" rel="stylesheet">

{{-- CARRUSEL HERO DE LA RAMA DE MARIA (si existe el componente) --}}
@if (view()->exists('componentes.hero-carrusel'))
    @include('componentes.hero-carrusel')
@else
    <section class="bg-black text-white py-5 border-bottom border-dark sc-font">
        <div class="container-fluid px-3 px-xl-5 py-4 py-lg-5">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="text-uppercase fw-bold small mb-2" style="letter-spacing: 0.14em; color: #b5b5b5;">
                        COLECCIÓN OFICIAL · RENDIMIENTO Y ESTILO
                    </div>
                    <h1 class="display-3 fw-bold text-uppercase mb-3" style="letter-spacing: -0.02em; line-height: 0.95;">
                        SUPERA CADA LÍMITE.
                    </h1>
                    <p class="lead mb-4" style="color: #d4d4d4; max-width: 560px; font-size: 16px;">
                        Equipamiento deportivo de alto rendimiento. Explora nuestra selección y visualiza productos seleccionados en 3D interactivo.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('catalogo.index') }}" class="sc-btn-white text-decoration-none">
                            <span>Explorar catálogo</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="#novedades" class="btn btn-outline-light rounded-0 text-uppercase fw-bold px-4 py-2" style="letter-spacing: 0.08em; font-size: 13px;">
                            Ver novedades
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

{{-- NOVEDADES / DESTACADOS --}}
<section id="novedades" class="container-fluid px-3 px-xl-5 py-5 sc-font">
    <div class="d-flex justify-content-between align-items-end mb-4 pb-2 border-bottom border-dark">
        <div>
            <div class="text-uppercase small fw-bold text-muted" style="letter-spacing: 0.1em;">LO MÁS RECIENTE</div>
            <h2 class="fw-bold text-uppercase mb-0" style="letter-spacing: -0.01em;">Novedades y Destacados</h2>
        </div>
        <a href="{{ route('catalogo.index') }}" class="text-dark fw-bold text-uppercase small text-decoration-none" style="letter-spacing: 0.08em;">
            Ver todo <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 sc-home-grid">
        @forelse ($novedades as $producto)
            <div class="col sc-home-product-col">
                <a href="{{ route('productos.show', $producto->id) }}" class="sc-home-product-card">
                    <div class="sc-home-product-media">
                        @if ($producto->url_miniatura)
                            <img src="{{ $producto->url_miniatura }}" alt="{{ $producto->nombre }}" loading="lazy" decoding="async">
                        @else
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary">
                                <i class="bi bi-bag fs-1"></i>
                            </div>
                        @endif

                        @if (!empty($producto->modelo_3d))
                            <span class="sc-home-badge-3d"><i class="bi bi-box"></i> 3D</span>
                        @endif

                        @if ($producto->precio_oferta)
                            <span class="sc-home-badge-offer">Oferta</span>
                        @endif
                    </div>

                    <div class="sc-home-product-body">
                        <div class="sc-home-product-price">
                            @if ($producto->precio_oferta)
                                <span class="offer">L {{ number_format($producto->precio_oferta, 2) }}</span>
                                <span class="old">L {{ number_format($producto->precio, 2) }}</span>
                            @else
                                <span>L {{ number_format($producto->precio, 2) }}</span>
                            @endif
                        </div>

                        <h3 class="sc-home-product-title">{{ $producto->nombre }}</h3>

                        <div class="sc-home-product-meta">
                            {{ $producto->marca->nombre ?? 'Sport Center' }}{{ !empty($producto->categoria->nombre) ? ' · ' . $producto->categoria->nombre : '' }}
                        </div>
                    </div>

                    <div class="sc-home-product-footer">
                        <span class="sc-home-product-cta"><i class="bi bi-bag-plus me-1"></i>Seleccionar producto</span>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12">
                <div class="p-4 text-center" style="background: #eceff1;">
                    No hay productos disponibles por el momento.
                </div>
            </div>
        @endforelse
    </div>
</section>

{{-- OFERTAS ESPECIALES --}}
@if (isset($ofertas) && $ofertas->count() > 0)
<section class="py-5 border-top" style="background-color: #f7f7f7;">
    <div class="container-fluid px-3 px-xl-5 sc-font">
        <div class="d-flex justify-content-between align-items-end mb-4 pb-2 border-bottom border-dark">
            <div>
                <div class="text-uppercase small fw-bold text-danger" style="letter-spacing: 0.1em;">PRECIOS ESPECIALES</div>
                <h2 class="fw-bold text-uppercase mb-0" style="letter-spacing: -0.01em;">Ofertas</h2>
            </div>
            <a href="{{ route('catalogo.index') }}" class="text-dark fw-bold text-uppercase small text-decoration-none" style="letter-spacing: 0.08em;">
                Explorar ofertas <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 sc-home-grid">
            @foreach ($ofertas as $producto)
                <div class="col sc-home-product-col">
                    <a href="{{ route('productos.show', $producto->id) }}" class="sc-home-product-card">
                        <div class="sc-home-product-media">
                            @if ($producto->url_miniatura)
                                <img src="{{ $producto->url_miniatura }}" alt="{{ $producto->nombre }}" loading="lazy" decoding="async">
                            @else
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary">
                                    <i class="bi bi-bag fs-1"></i>
                                </div>
                            @endif

                            @if (!empty($producto->modelo_3d))
                                <span class="sc-home-badge-3d"><i class="bi bi-box"></i> 3D</span>
                            @endif

                            <span class="sc-home-badge-offer">Oferta</span>
                        </div>

                        <div class="sc-home-product-body">
                            <div class="sc-home-product-price">
                                <span class="offer">L {{ number_format($producto->precio_oferta, 2) }}</span>
                                <span class="old">L {{ number_format($producto->precio, 2) }}</span>
                            </div>

                            <h3 class="sc-home-product-title">{{ $producto->nombre }}</h3>

                            <div class="sc-home-product-meta">
                                {{ $producto->marca->nombre ?? 'Sport Center' }}{{ !empty($producto->categoria->nombre) ? ' · ' . $producto->categoria->nombre : '' }}
                            </div>
                        </div>

                        <div class="sc-home-product-footer">
                            <span class="sc-home-product-cta"><i class="bi bi-bag-plus me-1"></i>Seleccionar producto</span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@include('tienda.partials.temporada')
@include('tienda.partials.carrusel-estilo')
@endsection

@push('scripts')
<script src="{{ asset('js/novedades-carrusel.js') }}" defer></script>
@endpush
