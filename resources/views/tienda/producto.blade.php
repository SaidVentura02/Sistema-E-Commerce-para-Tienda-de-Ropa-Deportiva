
@extends('layouts.tienda')

@section('titulo', $producto->nombre . ' | Sport Center')

@section('content')

<div class="container px-4 px-lg-5 py-5">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('inicio') }}">Inicio</a></li>
            <li class="breadcrumb-item">{{ $producto->categoria->nombre }}</li>
            <li class="breadcrumb-item active">{{ $producto->nombre }}</li>
        </ol>
    </nav>

    <div class="row gx-5 align-items-start mt-4">
        {{-- Imagen del producto --}}
        <div class="col-md-6 mb-4">
            @if ($producto->imagenPrincipal && file_exists(public_path($producto->imagenPrincipal->ruta)))
                <img src="{{ asset($producto->imagenPrincipal->ruta) }}" alt="{{ $producto->nombre }}" class="img-fluid rounded border w-100">
            @elseif (file_exists(public_path('img/productos/sinimagen.jpg')))
                <img src="{{ asset('img/productos/no-disponible.jpg') }}" alt="Imagen no disponible" class="img-fluid rounded border w-100">
            @else
                <div class="bg-light border rounded ratio ratio-1x1">
                    <div class="d-flex flex-column justify-content-center align-items-center text-secondary">
                        <i class="bi bi-image display-1"></i>
                        <p class="mt-3">Imagen no disponible</p>
                    </div>
                </div>
            @endif

        </div>

        {{-- Informacion del producto --}}
        <div class="col-md-6">
            <p class="text-muted mb-2">{{ $producto->marca->nombre }}</p>
            <h1 class="fw-bold">{{ $producto->nombre }}</h1>

            <div class="fs-4 my-3">
                @if ($producto->precio_oferta)
                    <span class="text-decoration-line-through text-muted">L {{ number_format($producto->precio, 2) }}</span>
                    <span class="text-danger fw-bold">L {{ number_format($producto->precio_oferta, 2) }}</span>

                @else
                    <span class="fw-bold">L {{ number_format($producto->precio, 2) }}</span>
                @endif
            </div>

            <p class="lead">{{ $producto->descripcion }}</p>
            <hr>
            <p><strong>Categoria:</strong>{{ $producto->categoria->nombre }}</p>
            <p><strong>Disciplina:</strong>{{ $producto->disciplina->nombre }}</p>
            <p><strong>Genero:</strong>{{ $producto->genero }}</p>

            <a href="{{ route('inicio') }}" class="btn btn-outline-dark mt-3"><i class="bi bi-arrow-left"></i>Volver a la tienda</a>

        </div>

    </div>

</div>

@endsection
