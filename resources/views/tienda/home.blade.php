@extends('layouts.tienda')

@section('titulo', 'Sport Center | Tienda Oficial')

@section('content')

@include('componentes.hero-carrusel')

{{-- NOVEDADES / DESTACADOS --}}
<section id="novedades" class="container px-4 px-lg-5 py-5 ad-font">
    <div class="d-flex justify-content-between align-items-end mb-4 pb-2 border-bottom border-dark">
        <div>
            <div class="text-uppercase small fw-bold text-muted" style="letter-spacing: 0.1em;">LO MÁS RECIENTE</div>
            <h2 class="fw-bold text-uppercase mb-0" style="letter-spacing: -0.01em;">Novedades y Destacados</h2>
        </div>
        <a href="{{ route('catalogo.index') }}" class="text-dark fw-bold text-uppercase small text-decoration-none" style="letter-spacing: 0.08em;">
            Ver todo <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="row g-4">
        @forelse ($novedades as $producto)
            <div class="col-6 col-md-4 col-lg-3">
                <a href="{{ route('productos.show', $producto->id) }}" class="text-decoration-none text-dark d-block h-100 ad-card">
                    <div class="position-relative d-flex align-items-center justify-content-center overflow-hidden" style="aspect-ratio: 1 / 1; background-color: #eceff1;">
                        @if ($producto->url_imagen)
                            <img src="{{ $producto->url_imagen }}"
                                 alt="{{ $producto->nombre }}"
                                 class="w-100 h-100"
                                 style="object-fit: contain; padding: 1rem;">
                        @else
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary">
                                <i class="bi bi-bag fs-1"></i>
                            </div>
                        @endif

                        {{-- Etiqueta si tiene modelo 3D --}}
                        @if (!empty($producto->modelo_3d))
                            <span class="position-absolute top-0 start-0 bg-black text-white px-2 py-1 fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.08em;">
                                <i class="bi bi-box"></i> 3D
                            </span>
                        @endif

                        {{-- Etiqueta de oferta --}}
                        @if ($producto->precio_oferta)
                            <span class="position-absolute bottom-0 start-0 bg-white text-danger px-2 py-1 fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.06em;">
                                Oferta
                            </span>
                        @endif
                    </div>

                    <div class="pt-3">
                        <div class="text-uppercase text-muted small" style="font-size: 11px; letter-spacing: 0.06em;">
                            {{ $producto->marca->nombre ?? 'Sport Center' }} · {{ $producto->categoria->nombre ?? '' }}
                        </div>
                        <h3 class="fw-bold mt-1 mb-1" style="font-size: 15px; line-height: 1.3;">
                            {{ $producto->nombre }}
                        </h3>
                        <div>
                            @if ($producto->precio_oferta)
                                <span class="fw-bold me-2" style="color: #e32b2b;">L {{ number_format($producto->precio_oferta, 2) }}</span>
                                <span class="text-decoration-line-through text-muted small">L {{ number_format($producto->precio, 2) }}</span>
                            @else
                                <span class="fw-bold">L {{ number_format($producto->precio, 2) }}</span>
                            @endif
                        </div>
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
    <div class="container px-4 px-lg-5 ad-font">
        <div class="d-flex justify-content-between align-items-end mb-4 pb-2 border-bottom border-dark">
            <div>
                <div class="text-uppercase small fw-bold text-danger" style="letter-spacing: 0.1em;">PRECIOS ESPECIALES</div>
                <h2 class="fw-bold text-uppercase mb-0" style="letter-spacing: -0.01em;">Ofertas</h2>
            </div>
            <a href="{{ route('catalogo.index') }}" class="text-dark fw-bold text-uppercase small text-decoration-none" style="letter-spacing: 0.08em;">
                Explorar ofertas <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">
            @foreach ($ofertas as $producto)
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="{{ route('productos.show', $producto->id) }}" class="text-decoration-none text-dark d-block h-100 ad-card">
                        <div class="position-relative d-flex align-items-center justify-content-center overflow-hidden" style="aspect-ratio: 1 / 1; background-color: #eceff1;">
                            @if ($producto->url_imagen)
                                <img src="{{ $producto->url_imagen }}"
                                     alt="{{ $producto->nombre }}"
                                     class="w-100 h-100"
                                     style="object-fit: contain; padding: 1rem;">
                            @else
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary">
                                    <i class="bi bi-bag fs-1"></i>
                                </div>
                            @endif

                            @if (!empty($producto->modelo_3d))
                                <span class="position-absolute top-0 start-0 bg-black text-white px-2 py-1 fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.08em;">
                                    <i class="bi bi-box"></i> 3D
                                </span>
                            @endif

                            <span class="position-absolute bottom-0 start-0 bg-white text-danger px-2 py-1 fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.06em;">
                                Oferta
                            </span>
                        </div>

                        <div class="pt-3">
                            <div class="text-uppercase text-muted small" style="font-size: 11px; letter-spacing: 0.06em;">
                                {{ $producto->marca->nombre ?? 'Sport Center' }} · {{ $producto->categoria->nombre ?? '' }}
                            </div>
                            <h3 class="fw-bold mt-1 mb-1" style="font-size: 15px; line-height: 1.3;">
                                {{ $producto->nombre }}
                            </h3>
                            <div>
                                <span class="fw-bold me-2" style="color: #e32b2b;">L {{ number_format($producto->precio_oferta, 2) }}</span>
                                <span class="text-decoration-line-through text-muted small">L {{ number_format($producto->precio, 2) }}</span>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection