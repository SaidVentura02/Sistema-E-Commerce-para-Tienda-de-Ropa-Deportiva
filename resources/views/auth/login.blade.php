
@extends('layouts.tienda')

@section('titulo', 'Iniciar sesión | Sport Center')

@section('content')

<section class="sc-auth-wrapper">
    <div class="container px-4 px-lg-5">
        <div class="row g-4 align-items-stretch justify-content-center">

            {{-- Columna del formulario de Login --}}
            <div class="col-12 col-lg-6">
                <div class="sc-auth-card h-100">
                    <div class="text-uppercase small fw-bold mb-1" style="letter-spacing: 0.12em; color: #767677;">
                        Acceso clientes · Sport Center
                    </div>
                    <h1 class="sc-auth-title mb-2">INICIAR SESIÓN</h1>
                    <p class="mb-4" style="font-size: 15px; color: #222;">
                        Ingresa con tu correo y contraseña para gestionar tu carrito, tus pedidos y tus facturas SAR.
                    </p>

                    @if (session('success'))
                        <div class="alert alert-dark rounded-0 mb-3" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="alert rounded-0 border-dark mb-3" style="background: #eceff1; color: #000;" role="alert">
                            <i class="bi bi-bag-check me-1"></i> {{ session('info') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert rounded-0 mb-3" style="background: #fff5f5; border: 1px solid #e32b2b; color: #e32b2b;" role="alert">
                            <ul class="mb-0 ps-3 small fw-bold">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.post') }}" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label sc-label">Correo electrónico *</label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   class="form-control sc-input @error('email') is-invalid @enderror"
                                   placeholder="ejemplo@correo.com"
                                   required
                                   autofocus>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="password" class="form-label sc-label mb-0">Contraseña *</label>
                                <button type="button" id="togglePassword" class="btn btn-link text-dark p-0 small fw-bold text-uppercase" style="font-size: 12px;">
                                    Mostrar
                                </button>
                            </div>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control sc-input mt-1 @error('password') is-invalid @enderror"
                                   placeholder="••••••••"
                                   required>
                        </div>

                        <button type="submit" class="sc-cta-primary mb-3">
                            <span>Iniciar sesión</span>
                            <i class="bi bi-arrow-right fs-5"></i>
                        </button>
                    </form>

                    <div class="pt-3 mt-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small">¿Aún no tienes una cuenta?</span>
                        <a href="{{ route('register') }}" class="sc-shop-link" style="font-size: 14px;">
                            Crear cuenta ahora
                        </a>
                    </div>
                </div>
            </div>

            {{-- Columna lateral estilo editorial deportivo --}}
            <div class="col-12 col-lg-5">
                <div class="sc-auth-benefits">
                    <div>
                        <span class="badge bg-white text-dark rounded-0 fw-bold mb-3" style="letter-spacing: 0.1em;">
                            SPORT CENTER CLUB
                        </span>
                        <h2 class="mb-3">ENTRENA CON VENTAJA</h2>
                        <p class="mb-4" style="color: #c7c7c7; font-size: 15px;">
                            Al iniciar sesión en Sport Center desbloqueas una experiencia de compra rápida y personalizada:
                        </p>

                        <ul class="list-unstyled d-grid gap-3 mb-4" style="font-size: 15px;">
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-square text-white mt-1"></i>
                                <span>Guarda tus artículos en el carrito y finaliza tu compra en segundos.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-square text-white mt-1"></i>
                                <span>Guarda tus direcciones de entrega en mapa para envíos en todo Honduras.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-square text-white mt-1"></i>
                                <span>Descarga e imprime tus facturas SAR al instante.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-3 border-top border-secondary">
                        <a href="{{ route('register') }}" class="sc-btn-white w-100 justify-content-between">
                            <span>Registrarse gratis</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('togglePassword');
    const passInput = document.getElementById('password');
    if (!toggleBtn || !passInput) return;

    toggleBtn.addEventListener('click', () => {
        const esPassword = passInput.type === 'password';
        passInput.type = esPassword ? 'text' : 'password';
        toggleBtn.textContent = esPassword ? 'Ocultar' : 'Mostrar';
    });
});
</script>

@endsection