
@extends('layouts.tienda')

@section('titulo', 'Crear cuenta | Sport Center')

@section('content')

<section class="ad-auth-wrapper">
    <div class="container px-4 px-lg-5">
        <div class="row g-4 align-items-stretch justify-content-center">

            {{-- Columna del formulario de Registro --}}
            <div class="col-12 col-lg-7">
                <div class="ad-auth-card h-100">
                    <div class="text-uppercase small fw-bold mb-1" style="letter-spacing: 0.12em; color: #767677;">
                        Registro de clientes · Sport Center
                    </div>
                    <h1 class="ad-auth-title mb-2">CREAR CUENTA</h1>
                    <p class="mb-4" style="font-size: 15px; color: #222;">
                        Completa tus datos para comprar en línea, guardar tus direcciones de entrega y emitir facturas SAR.
                    </p>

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

                    <form action="{{ route('register.post') }}" method="POST" novalidate>
                        @csrf

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="inputName" class="form-label ad-label">Nombre completo *</label>
                                <input type="text"
                                       class="form-control ad-input @error('name') is-invalid @enderror"
                                       id="inputName"
                                       name="name"
                                       value="{{ old('name') }}"
                                       placeholder="Ej. Mario David Sandrez"
                                       required
                                       autofocus>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputTelefono" class="form-label ad-label">Número telefónico</label>
                                <input type="tel"
                                       class="form-control ad-input @error('telefono') is-invalid @enderror"
                                       id="inputTelefono"
                                       name="telefono"
                                       value="{{ old('telefono') }}"
                                       placeholder="9988-XXXX">
                                @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputRtn" class="form-label ad-label">RTN <span class="text-muted fw-normal">(opcional)</span></label>
                                <input type="text"
                                       class="form-control ad-input @error('rtn') is-invalid @enderror"
                                       id="inputRtn"
                                       name="rtn"
                                       value="{{ old('rtn') }}"
                                       inputmode="numeric"
                                       placeholder="0801XXXXXXXXXX">
                                @error('rtn') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputFechaNacimiento" class="form-label ad-label">Fecha de nacimiento *</label>
                                <input type="date"
                                       class="form-control ad-input @error('fecha_nacimiento') is-invalid @enderror"
                                       id="inputFechaNacimiento"
                                       name="fecha_nacimiento"
                                       value="{{ old('fecha_nacimiento') }}"
                                       max="{{ now()->subDay()->format('Y-m-d') }}"
                                       required>
                                @error('fecha_nacimiento') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputEmail" class="form-label ad-label">Correo electrónico *</label>
                                <input type="email"
                                       class="form-control ad-input @error('email') is-invalid @enderror"
                                       id="inputEmail"
                                       name="email"
                                       value="{{ old('email') }}"
                                       placeholder="ejemplo@correo.com"
                                       required>
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <div class="p-2 small" style="background: #eceff1; color: #000;">
                                    <i class="bi bi-tag-fill me-1"></i> Tu fecha de nacimiento se utiliza para aplicar automáticamente descuentos de Tercera y Cuarta Edad en tus compras.
                                </div>
                            </div>

                            <div class="col-12 mb-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="inputPassword" class="form-label ad-label mb-0">Contraseña *</label>
                                    <button type="button" id="toggleRegisterPassword" class="btn btn-link text-dark p-0 small fw-bold text-uppercase" style="font-size: 12px;">
                                        Mostrar
                                    </button>
                                </div>
                                <input type="password"
                                       class="form-control ad-input mt-1 @error('password') is-invalid @enderror"
                                       id="inputPassword"
                                       name="password"
                                       placeholder="Mínimo 5 caracteres"
                                       required>
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <button type="submit" class="ad-cta-primary mt-3">
                            <span>Crear cuenta</span>
                            <i class="bi bi-arrow-right fs-5"></i>
                        </button>
                    </form>

                    <div class="pt-3 mt-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small">¿Ya tienes una cuenta?</span>
                        <a href="{{ route('login') }}" class="ad-shop-link" style="font-size: 14px;">
                            Iniciar sesión
                        </a>
                    </div>
                </div>
            </div>

            {{-- Columna lateral estilo editorial deportivo --}}
            <div class="col-12 col-lg-5">
                <div class="ad-auth-benefits">
                    <div>
                        <span class="badge bg-white text-dark rounded-0 fw-bold mb-3" style="letter-spacing: 0.1em;">
                            SPORT CENTER CLUB
                        </span>
                        <h2 class="mb-3">ÚNETE AL EQUIPO</h2>
                        <p class="mb-4" style="color: #c7c7c7; font-size: 15px;">
                            Regístrate en menos de un minuto y aprovecha todos los beneficios de nuestra tienda deportiva:
                        </p>

                        <ul class="list-unstyled d-grid gap-3 mb-4" style="font-size: 15px;">
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-square text-white mt-1"></i>
                                <span>Descuentos automáticos aplicables según tu perfil de cliente.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-square text-white mt-1"></i>
                                <span>Envíos rápidos a domicilio o retiro en nuestras sucursales de Tegucigalpa y San Pedro Sula.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-square text-white mt-1"></i>
                                <span>Guarda tu RTN para facturación electrónica SAR sin volver a digitarlo.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-3 border-top border-secondary">
                        <a href="{{ route('login') }}" class="ad-btn-white w-100 justify-content-between">
                            <span>Ya tengo cuenta</span>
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
    const toggleBtn = document.getElementById('toggleRegisterPassword');
    const passInput = document.getElementById('inputPassword');
    if (!toggleBtn || !passInput) return;


    toggleBtn.addEventListener('click', () => {
        const esPassword = passInput.type === 'password';
        passInput.type = esPassword ? 'text' : 'password';
        toggleBtn.textContent = esPassword ? 'Ocultar' : 'Mostrar';
    });
});
</script>

@endsection