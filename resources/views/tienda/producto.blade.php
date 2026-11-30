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
            <p><strong>Categoria:</strong> {{ $producto->categoria->nombre }}</p>
            <p><strong>Disciplina:</strong> {{ $producto->disciplina->nombre }}</p>
            <p><strong>Genero:</strong> {{ $producto->genero }}</p>

            <hr>
            {{-- Seleccion de talla --}}
            <div class="mb-4">
                <h5 class="fw-bold">Selecciona tu talla</h5>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    @forelse ($tallas as $talla)
                        <input type="radio" class="btn-check" name="talla" id="talla{{ $talla->id }}" value="{{ $talla->id }}" autocomplete="off">
                        <label class="btn btn-outline-dark" for="talla{{ $talla->id }}">{{ $talla->nombre }}</label>
                    @empty
                        <p class="text-muted">No hay tallas disponibles</p>
                    @endforelse
                </div>
            </div>

            {{-- Seleccion de color --}}
            <div class="mb-4">
                <h5 class="fw-bold">Selecciona tu color</h5>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    @forelse ($colores as $color)
                        <input type="radio" class="btn-check" name="color" id="color{{ $color->id }}" value="{{ $color->id }}" autocomplete="off">
                        <label class="btn btn-outline-dark" for="color{{ $color->id }}">
                            <i class="bi bi-circle-fill" style="color: {{ $color->codigo_hex }}"></i>
                            {{ $color->nombre }}
                        </label>
                    @empty
                        <p class="text-muted">No hay colores disponibles</p>
                    @endforelse
                </div>
            </div>

            {{-- Informacion de stock --}}
            <div class="alert alert-secondary" id="informacionstock" data-ruta="{{ route('productos.stock', $producto->id) }}" role="status">
                Selecciona una talla y un color para consultar la disponibilidad del producto.
            </div>

            {{-- Seleccion de cantidad --}}
            <div class="mb-4">
                <h5 class="fw-bold">Cantidad</h5>
                <div class="row g-2 align-items-center">
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-dark" id="restarcantidad" disabled><i class="bi bi-dash"></i></button>
                    </div>
                    <div class="col-3">
                        <input type="number" class="form-control text-center" id="cantidad" name="cantidad" value="0" min="0" readonly>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-dark" id="sumarcantidad" disabled><i class="bi bi-plus"></i></button>
                    </div>
                </div>
            </div>

            {{-- Identificador de la variante seleccionada --}}
            <input type="hidden" id="varianteid" name="variante_id">

            {{-- Boton conectado al carrito --}}
            <button type="button" class="btn btn-dark w-100 mb-3" id="agregarcarrito" disabled>
                <i class="bi bi-cart-plus"></i> Agregar al carrito
            </button>

            <div id="alerta-carrito" class="alert d-none" role="alert"></div>

            <div class="d-flex gap-2 mt-3">
                <a href="{{ route('inicio') }}" class="btn btn-outline-dark"><i class="bi bi-arrow-left"></i> Volver a la tienda</a>
                <a href="{{ route('carrito.index') }}" class="btn btn-outline-success"><i class="bi bi-bag"></i> Ir al carrito</a>
            </div>
        </div>
    </div>

</div>

<script src="{{ asset('js/producto.js') }}" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const btnAgregar = document.getElementById('agregarcarrito');
    const alerta = document.getElementById('alerta-carrito');
    const inputVariante = document.getElementById('varianteid');
    const inputCantidad = document.getElementById('cantidad');

    if (!btnAgregar) return;

    // Habilita el botón automáticamente en cuanto producto.js rellena #varianteid y #cantidad > 0
    setInterval(() => {
        const tieneVariante = inputVariante && inputVariante.value !== '';
        const tieneCantidad = inputCantidad && parseInt(inputCantidad.value || '0', 10) > 0;
        if (tieneVariante && tieneCantidad && !btnAgregar.dataset.enviando) {
            btnAgregar.disabled = false;
        } else if (!tieneVariante || !tieneCantidad) {
            btnAgregar.disabled = true;
        }
    }, 200);

    btnAgregar.addEventListener('click', async () => {
        const varianteId = inputVariante.value;
        const cantidad = parseInt(inputCantidad.value || '0', 10);

        if (!varianteId || cantidad <= 0) {
            alerta.className = 'alert alert-warning';
            alerta.textContent = 'Selecciona una talla, un color y una cantidad válida.';
            return;
        }

        btnAgregar.dataset.enviando = '1';
        btnAgregar.disabled = true;

        try {
            const resp = await fetch("{{ route('carrito.agregar') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ variante_id: varianteId, cantidad: cantidad })
            });

            const data = await resp.json();

            if (!resp.ok || !data.ok) {
                alerta.className = 'alert alert-danger';
                alerta.textContent = data.mensaje || 'No se pudo agregar al carrito.';
                return;
            }

            alerta.className = 'alert alert-success';
            alerta.textContent = `${data.mensaje} (${data.resumen.unidades} artículo(s) en tu carrito)`;
        } catch (err) {
            alerta.className = 'alert alert-danger';
            alerta.textContent = 'Error de conexión al agregar el producto.';
        } finally {
            delete btnAgregar.dataset.enviando;
            btnAgregar.disabled = false;
        }
    });
});
</script>

@endsection