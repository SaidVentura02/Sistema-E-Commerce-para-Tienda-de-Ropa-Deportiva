@extends('layouts.tienda')

@section('titulo', 'Inicio')

@section('content')

    @php
        $colores = ['#3d5a45', '#a8553a', '#9a6b3c', '#2e3236'];
    @endphp

    <header class="bg-dark py-5">
        <div class="container px-4 px-lg-5 my-5">
            <div class="text-center text-white">
                <p class="text-uppercase text-white-50 mb-2">Nueva temporada</p>
                <h1 class="display-4 fw-bolder">Entrena sin límites</h1>
                <p class="lead fw-normal text-white-50 mb-4">Ropa y calzado deportivo para Fútbol, Running, Basketball y Gimnasio.</p>
                <a class="btn btn-light btn-lg px-4" href="{{ route('catalogo.index') }}">Ver colección</a>
            </div>
        </div>
    </header>

    <section class="py-5" id="disciplinas">
        <div class="container px-4 px-lg-5">
            <h2 class="fw-bolder text-center mb-4">Compra por disciplina</h2>
            <div class="row gx-4 gx-lg-5 row-cols-2 row-cols-lg-4 g-4">
                @foreach ($disciplinas as $disciplina)
                    <div class="col">
                        <a href="{{ route('catalogo.index', ['disciplina' => $disciplina->nombre]) }}" class="card text-white text-decoration-none h-100 border-0 shadow-sm" style="background-color: {{ $colores[$loop->index] ?? '#2e3236' }}">
                            <div class="card-body d-flex align-items-center justify-content-center py-5">
                                <h5 class="card-title fw-bolder mb-0">{{ $disciplina->nombre }}</h5>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="py-5 bg-light" id="novedades">
        <div class="container px-4 px-lg-5">
            <h2 class="fw-bolder text-center mb-4">Novedades</h2>
            <div class="row gx-4 gx-lg-5 row-cols-2 row-cols-md-3 row-cols-xl-4 justify-content-center">
                @foreach ($novedades as $producto)
                    <div class="col mb-5">
                        <div class="card h-100 position-relative">
                            <div class="badge bg-dark text-white position-absolute" style="top: 0.5rem; right: 0.5rem; z-index: 10;">Nuevo</div>
                            <div class="ratio ratio-4x3 bg-secondary bg-opacity-10">
                                @if ($producto->imagenPrincipal && file_exists(public_path($producto->imagenPrincipal->ruta)))
                                    <img src="{{ asset($producto->imagenPrincipal->ruta) }}" alt="{{ $producto->nombre }}" style="object-fit: cover">
                                @elseif (file_exists(public_path('img/productos/no-disponible.jpg')))
                                    <img src="{{ asset('img/productos/no-disponible.jpg') }}" alt="Imagen no disponible" style="object-fit: contain">
                                @else
                                    <div class="d-flex align-items-center justify-content-center text-secondary">
                                        <i class="bi-bag fs-1"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body p-4 text-center">
                                <h5 class="fw-bolder">{{ $producto->nombre }}</h5>
                                L {{ number_format($producto->precio, 2) }}
                            </div>
                            <div class="card-footer p-4 pt-0 border-top-0 bg-transparent text-center">
                            <!--PRIMERA APARICION-->
                                <a class="btn btn-outline-dark mt-auto" href="{{ route('productos.show', $producto->id) }}">Ver producto</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="py-5" id="ofertas">
        <div class="container px-4 px-lg-5">
            <h2 class="fw-bolder text-center mb-4">Ofertas</h2>
            <div class="row gx-4 gx-lg-5 row-cols-2 row-cols-md-3 row-cols-xl-4 justify-content-center">
                @foreach ($ofertas as $producto)
                    <div class="col mb-5">
                        <div class="card h-100 position-relative">
                            <div class="badge bg-danger text-white position-absolute" style="top: 0.5rem; right: 0.5rem; z-index: 10;">Oferta</div>
                            <div class="ratio ratio-4x3 bg-secondary bg-opacity-10">
                                @if ($producto->imagenPrincipal && file_exists(public_path($producto->imagenPrincipal->ruta)))
                                    <img src="{{ asset($producto->imagenPrincipal->ruta) }}" alt="{{ $producto->nombre }}" style="object-fit: cover">
                                @elseif (file_exists(public_path('img/productos/no-disponible.jpg')))
                                    <img src="{{ asset('img/productos/no-disponible.jpg') }}" alt="Imagen no disponible" style="object-fit: contain">
                                @else
                                    <div class="d-flex align-items-center justify-content-center text-secondary">
                                        <i class="bi-bag fs-1"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body p-4 text-center">
                                <h5 class="fw-bolder">{{ $producto->nombre }}</h5>
                                <span class="text-muted text-decoration-line-through">L {{ number_format($producto->precio, 2) }}</span>
                                L {{ number_format($producto->precio_oferta, 2) }}
                            </div>
                            <div class="card-footer p-4 pt-0 border-top-0 bg-transparent text-center">
                                                            <!--SEGUNDA APARICION-->
                                <a class="btn btn-outline-dark mt-auto" href="{{ route('productos.show', $producto->id) }}">Ver producto</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

@endsection