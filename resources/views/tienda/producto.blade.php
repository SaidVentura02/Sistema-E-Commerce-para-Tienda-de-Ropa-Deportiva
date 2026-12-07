@extends('layouts.tienda')

@section('titulo', $producto->nombre . ' | Sport Center')

@section('content')

<div class="container px-4 px-lg-5 py-4 py-lg-5 sc-prod-page">

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb sc-prod-breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('inicio') }}">Inicio</a></li>
            <li class="breadcrumb-item"><a href="{{ route('catalogo.index', ['categoria' => $producto->categoria->nombre]) }}">{{ $producto->categoria->nombre }}</a></li>
            <li class="breadcrumb-item active text-dark">{{ $producto->nombre }}</li>
        </ol>
    </nav>

    <div class="row gx-5 align-items-start">
        {{-- Imagen del producto + Visor 3D interactivo --}}
        <div class="col-md-6 mb-4">
            <div class="sc-prod-media position-relative">
                {{-- Vista 2D (Imagen desde TiDB Cloud o respaldo local) --}}
                <div id="vista-2d" class="w-100 h-100 d-flex align-items-center justify-content-center">
                    @if ($galeria->isNotEmpty())
                        <img id="foto-producto" src="{{ $galeria->first()['url'] }}"
                             alt="{{ $producto->nombre }}"
                             style="width: 100%; height: 100%; object-fit: contain; padding: 1.5rem;">
                        <button type="button" id="btn-zoom-foto"
                                class="btn btn-light border rounded-0 position-absolute top-0 end-0 m-3"
                                style="z-index: 11;"
                                data-bs-toggle="modal" data-bs-target="#modalZoom"
                                aria-label="Ampliar fotografía">
                            <i class="bi bi-zoom-in" aria-hidden="true"></i> Ampliar
                        </button>
                    @else
                        <div class="d-flex flex-column justify-content-center align-items-center text-secondary">
                            <i class="bi bi-image display-1"></i>
                            <p class="mt-3 text-uppercase small fw-bold">Imagen no disponible</p>
                        </div>
                    @endif
                </div>

                {{-- Vista 3D (Solo si el producto tiene modelo_3d en la BD) --}}
                @if (!empty($producto->modelo_3d) && file_exists(public_path($producto->modelo_3d)))
                    <div id="vista-3d" class="w-100 h-100 d-none">
                        <model-viewer
                            data-src="{{ asset($producto->modelo_3d) }}"
                            alt="Modelo 3D de {{ $producto->nombre }}"
                            camera-controls
                            auto-rotate
                            shadow-intensity="1"
                            exposure="1"
                            style="width: 100%; height: 100%; background-color: #eceff1;">
                        </model-viewer>
                        <span id="estado-visor-3d" class="position-absolute top-0 start-0 m-3 p-2 bg-white text-dark small d-none" role="status"></span>
                    </div>

                    <button type="button"
                            id="btn-toggle-3d"
                            class="sc-btn-black position-absolute"
                            style="bottom: 16px; right: 16px; z-index: 10;">
                        <i class="bi bi-box"></i>
                        <span id="texto-toggle-3d">Ver en 3D</span>
                    </button>
                @endif
            </div>

            @if ($galeria->count() > 1)
                <div id="galeria-producto" class="d-flex flex-wrap gap-2 mt-3" role="group" aria-label="Galería de fotografías">
                    @foreach ($galeria as $foto)
                        <button type="button" class="btn border rounded-0 p-1 {{ $loop->first ? 'border-dark' : '' }}"
                                data-foto-url="{{ $foto['url'] }}"
                                aria-label="Ver fotografía {{ $loop->iteration }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                            <img src="{{ $foto['miniatura'] }}" alt="Fotografía {{ $loop->iteration }}"
                                 loading="lazy" decoding="async" width="76" height="76" style="object-fit: contain;">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Información del producto --}}
        <div class="col-md-6">
            <div class="sc-prod-kicker mb-1">
                {{ $producto->marca->nombre }} · {{ $producto->disciplina->nombre }}
            </div>
            <h1 class="sc-prod-title mb-3">{{ $producto->nombre }}</h1>

            <div class="my-3">
                @if ($producto->precio_oferta)
                    <span class="fw-bold fs-4 me-2" style="color: #e32b2b;">L {{ number_format($producto->precio_oferta, 2) }}</span>
                    <span class="text-decoration-line-through" style="color: #767677; font-size: 15px;">L {{ number_format($producto->precio, 2) }}</span>
                @else
                    <span class="fw-bold fs-4 text-dark">L {{ number_format($producto->precio, 2) }}</span>
                @endif
            </div>

            <p class="mb-4" style="font-size: 15px; line-height: 22px; color: #222;">{{ $producto->descripcion }}</p>

            <div class="d-flex flex-wrap gap-4 py-3 border-top border-bottom mb-4" style="font-size: 13px;">
                <div><span class="text-uppercase text-muted d-block">Categoría</span><strong>{{ $producto->categoria->nombre }}</strong></div>
                <div><span class="text-uppercase text-muted d-block">Disciplina</span><strong>{{ $producto->disciplina->nombre }}</strong></div>
                <div><span class="text-uppercase text-muted d-block">Género</span><strong>{{ $producto->genero }}</strong></div>
            </div>

            {{-- Selección de talla --}}
            <div class="mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="text-uppercase fw-bold small" style="letter-spacing: 0.08em;">Tallas</div>
                    @if ($tallas->isNotEmpty())
                        <button type="button" class="btn btn-link text-dark p-0 small"
                                data-bs-toggle="modal" data-bs-target="#modalGuiaTallas">
                            <i class="bi bi-rulers" aria-hidden="true"></i> Guía de medidas
                        </button>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @forelse ($tallas as $talla)
                        <input type="radio" class="btn-check" name="talla" id="talla{{ $talla->id }}" value="{{ $talla->id }}" autocomplete="off">
                        <label class="sc-size-label" for="talla{{ $talla->id }}">{{ $talla->nombre }}</label>
                    @empty
                        <p class="text-muted small">No hay tallas disponibles</p>
                    @endforelse
                </div>
            </div>

            {{-- Selección de color --}}
            <div class="mb-4">
                <div class="text-uppercase fw-bold small mb-2" style="letter-spacing: 0.08em;">Colores</div>
                <div class="d-flex flex-wrap gap-2">
                    @forelse ($colores as $color)
                        <input type="radio" class="btn-check" name="color" id="color{{ $color->id }}" value="{{ $color->id }}" autocomplete="off">
                        <label class="sc-size-label" for="color{{ $color->id }}">
                            <i class="bi bi-circle-fill" style="color: {{ $color->codigo_hex }}"></i>
                            {{ $color->nombre }}
                        </label>
                    @empty
                        <p class="text-muted small">No hay colores disponibles</p>
                    @endforelse
                </div>
            </div>

            {{-- Información de stock --}}
            <div class="alert rounded-0 border-0 mb-4" style="background: #eceff1; color: #000; font-size: 14px;" id="informacionstock" data-ruta="{{ route('productos.stock', $producto->id) }}" role="status">
                Selecciona una talla y un color para consultar la disponibilidad del producto.
            </div>

            {{-- Selección de cantidad --}}
            <div class="mb-4">
                <div class="text-uppercase fw-bold small mb-2" style="letter-spacing: 0.08em;">Cantidad</div>
                <div class="sc-qty-box">
                    <button type="button" id="restarcantidad" disabled><i class="bi bi-dash"></i></button>
                    <input type="number" id="cantidad" name="cantidad" value="0" min="0" readonly>
                    <button type="button" id="sumarcantidad" disabled><i class="bi bi-plus"></i></button>
                </div>
            </div>

            <input type="hidden" id="varianteid" name="variante_id">

            {{-- Botón conectado al carrito --}}
            <button type="button"
                    class="sc-cta-primary mb-3"
                    id="agregarcarrito"
                    data-url-agregar="{{ route('carrito.agregar') }}"
                    data-url-login="{{ route('login') }}"
                    data-csrf="{{ csrf_token() }}"
                    disabled>
                <span>Agregar al carrito</span>
                <i class="bi bi-arrow-right fs-5"></i>
            </button>

            @include('tienda.partials.apartar-producto')
            <div id="alerta-carrito" class="alert rounded-0 d-none" role="alert"></div>

            <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('inicio') }}" class="sc-cta-secondary"><i class="bi bi-arrow-left"></i> Volver a la tienda</a>
                <a href="{{ route('carrito.index') }}" class="sc-cta-secondary"><i class="bi bi-bag"></i> Ir al carrito</a>
            </div>
        </div>
    </div>

</div>

@if ($galeria->isNotEmpty())
    <div class="modal fade" id="modalZoom" tabindex="-1" aria-labelledby="tituloZoom" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-0">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="tituloZoom">{{ $producto->nombre }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <label for="nivel-zoom" class="form-label mb-0">Ampliación: <span id="porcentaje-zoom">100%</span></label>
                        <button type="button" id="restablecer-zoom" class="btn btn-outline-dark btn-sm rounded-0">Restablecer</button>
                    </div>
                    <input type="range" class="form-range mt-2" id="nivel-zoom" min="100" max="300" step="25" value="100">
                    <p class="small text-muted">Desplázate dentro de la fotografía para observar los detalles.</p>
                    <div id="contenedor-zoom" class="border" style="max-height: 60vh; overflow: auto;">
                        <img id="foto-zoom" alt="{{ $producto->nombre }}" class="d-block"
                             style="width: 100%; max-width: none; height: auto;">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

@if ($tallas->isNotEmpty())
    @include('tienda.partials.guia-tallas')
@endif

@push('scripts')
    <script src="{{ asset('js/producto.js') }}" defer></script>
    <script src="{{ asset('js/producto-ui.js') }}?v=galeria2" defer></script>
@endpush

@endsection

@push('scripts')
<script src="{{ asset('js/apartados.js') }}" defer></script>
@endpush
