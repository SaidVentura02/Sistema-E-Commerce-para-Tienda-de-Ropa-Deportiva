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
        {{-- Imagen del producto --}}
        <div class="col-md-6 mb-4">
            <div class="sc-prod-media">
                @if ($producto->imagenPrincipal && file_exists(public_path($producto->imagenPrincipal->ruta)))
                    <img src="{{ asset($producto->imagenPrincipal->ruta) }}" alt="{{ $producto->nombre }}">
                @elseif (file_exists(public_path('img/productos/no-disponible.jpg')))
                    <img src="{{ asset('img/productos/no-disponible.jpg') }}" alt="Imagen no disponible" style="object-fit: contain; padding: 2rem;">
                @else
                    <div class="d-flex flex-column justify-content-center align-items-center text-secondary">
                        <i class="bi bi-image display-1"></i>
                        <p class="mt-3 text-uppercase small fw-bold">Imagen no disponible</p>
                    </div>
                @endif
            </div>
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
                <div class="text-uppercase fw-bold small mb-2" style="letter-spacing: 0.08em;">Tallas</div>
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
            <button type="button" class="sc-cta-primary mb-3" id="agregarcarrito" disabled>
                <span>Agregar al carrito</span>
                <i class="bi bi-arrow-right fs-5"></i>
            </button>

            <div id="alerta-carrito" class="alert rounded-0 d-none" role="alert"></div>

            <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('inicio') }}" class="sc-cta-secondary"><i class="bi bi-arrow-left"></i> Volver a la tienda</a>
                <a href="{{ route('carrito.index') }}" class="sc-cta-secondary"><i class="bi bi-bag"></i> Ir al carrito</a>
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
            alerta.className = 'alert alert-warning rounded-0';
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

            if (resp.status === 401 || data.requires_auth) {
                window.location.href = data.redirect || "{{ route('login') }}";
                return;
            }

            if (!resp.ok || !data.ok) {
                alerta.className = 'alert alert-danger rounded-0';
                alerta.textContent = data.mensaje || 'No se pudo agregar al carrito.';
                return;
            }

            alerta.className = 'alert alert-dark rounded-0';
            alerta.textContent = `${data.mensaje} (${data.resumen.unidades} artículo(s) en tu carrito)`;
        } catch (err) {
            alerta.className = 'alert alert-danger rounded-0';
            alerta.textContent = 'Error de conexión al agregar el producto.';
        } finally {
            delete btnAgregar.dataset.enviando;
            btnAgregar.disabled = false;
        }
    });
});
</script>

@endsection