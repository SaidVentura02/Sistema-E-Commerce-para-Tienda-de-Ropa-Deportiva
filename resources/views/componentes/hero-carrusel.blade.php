@php
    $catalogoHero = [
        ['imagen' => 'img/hero-1', 'titulo' => 'Supera cada límite', 'boton' => 'Comprar ahora', 'enlace' => route('catalogo.index'), 'fondo' => 1],
        ['imagen' => 'img/hero-2', 'titulo' => 'Entrena como quieres', 'boton' => 'Ver mujer', 'enlace' => route('catalogo.index', ['genero' => 'Mujer']), 'fondo' => 2],
        ['imagen' => 'img/hero-3', 'titulo' => 'Rendimiento sin pausa', 'boton' => 'Ver hombre', 'enlace' => route('catalogo.index', ['genero' => 'Hombre']), 'fondo' => 3],
        ['imagen' => 'img/hero-4', 'titulo' => 'Juega a lo grande', 'boton' => 'Ver disciplinas', 'enlace' => route('catalogo.index', ['disciplina' => 'Fútbol']), 'fondo' => 4],
        ['imagen' => 'img/hero-5', 'titulo' => 'Precios especiales', 'boton' => 'Ver ofertas', 'enlace' => route('catalogo.index', ['ofertas' => 1]), 'fondo' => 5],
    ];

    $catalogoHero = collect($catalogoHero)->map(function ($s) {
        $s['archivo'] = collect(['opt-2560.webp', 'webp', 'jpg', 'jpeg', 'png'])
            ->map(fn ($ext) => $s['imagen'] . '.' . $ext)
            ->first(fn ($ruta) => file_exists(public_path($ruta)));
        return $s;
    });

    $conFoto = $catalogoHero->filter(fn ($s) => $s['archivo'])->values();
    $slides = $conFoto->isNotEmpty() ? $conFoto : $catalogoHero->take(3)->values();
@endphp

@push('styles')
    <link href="{{ asset('css/hero-carrusel.css') }}" rel="stylesheet">
@endpush

<section class="hc ad-font" aria-label="Destacados Sport Center">
    <div id="heroCarrusel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000" data-bs-pause="hover">
        <div class="carousel-indicators hc-indicadores">
            @foreach ($slides as $i => $slide)
                <button type="button"
                        data-bs-target="#heroCarrusel"
                        data-bs-slide-to="{{ $i }}"
                        class="{{ $i === 0 ? 'active' : '' }}"
                        @if ($i === 0) aria-current="true" @endif
                        aria-label="Imagen {{ $i + 1 }}"></button>
            @endforeach
        </div>

        <div class="carousel-inner">
            @foreach ($slides as $i => $slide)
                <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                    <a href="{{ $slide['enlace'] }}" class="hc-slide hc-fondo-{{ $slide['fondo'] }}" aria-label="{{ $slide['titulo'] }}">
                        @if ($slide['archivo'])
                            <img class="hc-imagen"
                                 src="{{ asset($slide['archivo']) }}"
                                 alt="{{ $slide['titulo'] }}"
                                 @if ($slide['archivo'] === $slide['imagen'] . '.opt-2560.webp' && file_exists(public_path($slide['imagen'] . '.opt-1600.webp')))
                                     srcset="{{ asset($slide['imagen'] . '.opt-1600.webp') }} 1600w, {{ asset($slide['archivo']) }} 2560w"
                                     sizes="100vw"
                                 @endif
                                 @if ($i === 0) fetchpriority="high" loading="eager" @else loading="lazy" decoding="async" @endif>
                        @endif
                        <span class="hc-capa">
                            <span class="hc-titulo">{{ $slide['titulo'] }}</span>
                            <span class="hc-boton">
                                <span>{{ $slide['boton'] }}</span>
                                <i class="bi bi-arrow-right"></i>
                            </span>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>

        <button type="button" class="hc-flecha hc-flecha-prev" data-bs-target="#heroCarrusel" data-bs-slide="prev" aria-label="Anterior">
            <i class="bi bi-chevron-left"></i>
        </button>
        <button type="button" class="hc-flecha hc-flecha-next" data-bs-target="#heroCarrusel" data-bs-slide="next" aria-label="Siguiente">
            <i class="bi bi-chevron-right"></i>
        </button>
    </div>
</section>