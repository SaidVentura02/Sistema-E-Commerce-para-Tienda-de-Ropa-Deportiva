@php
    $pestana = old('_formulario', $pestanaInicial);
    $pestana = $pestana === 'registro' ? 'registro' : 'login';
@endphp

<section class="sc-auth-wrapper">
    <div class="container px-4 px-lg-5">
        <div class="row g-4 align-items-stretch justify-content-center">
            <div class="col-12 col-lg-7">
                <div class="sc-auth-card h-100">
                    <div class="text-uppercase small fw-bold mb-1" style="letter-spacing: .12em; color: #767677;">SPORT CENTER CLUB</div>
                    <h1 class="sc-auth-title mb-3">TU CUENTA</h1>

                    @foreach (['success', 'info'] as $tipo)
                        @if (session($tipo))
                            <div class="alert alert-dark rounded-0 mb-3" role="alert">{{ session($tipo) }}</div>
                        @endif
                    @endforeach

                    @if ($errors->any())
                        <div class="alert alert-danger rounded-0 mb-3" role="alert">
                            <ul class="mb-0 ps-3 small">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <ul class="nav nav-tabs nav-fill mb-4" id="acceso-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button type="button" id="tab-login" class="nav-link rounded-0 text-dark {{ $pestana === 'login' ? 'active' : '' }}"
                                    data-bs-toggle="tab" data-bs-target="#panel-login" role="tab" aria-controls="panel-login"
                                    aria-selected="{{ $pestana === 'login' ? 'true' : 'false' }}">Iniciar sesión</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button type="button" id="tab-registro" class="nav-link rounded-0 text-dark {{ $pestana === 'registro' ? 'active' : '' }}"
                                    data-bs-toggle="tab" data-bs-target="#panel-registro" role="tab" aria-controls="panel-registro"
                                    aria-selected="{{ $pestana === 'registro' ? 'true' : 'false' }}">Crear cuenta</button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade {{ $pestana === 'login' ? 'show active' : '' }}" id="panel-login" role="tabpanel" aria-labelledby="tab-login">
                            <p class="mb-4">Accede a tu carrito, pedidos y facturas.</p>
                            <form method="POST" action="{{ route('login.post') }}">
                        @csrf
                        <input type="hidden" name="_formulario" value="login">

                        <div class="mb-3">
                            <label for="email" class="form-label sc-label">Correo electrónico *</label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   class="form-control sc-input @error('email') is-invalid @enderror"
                                   placeholder="ejemplo@correo.com"
                                   required>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="password" class="form-label sc-label mb-0">Contraseña *</label>
                                <button type="button"
                                        id="togglePassword"
                                        data-toggle-password="password"
                                        class="btn btn-link text-dark p-0 small fw-bold text-uppercase"
                                        style="font-size: 12px;">
                                    Mostrar
                                </button>
                            </div>
                            <input type="password"
                                   id="password" autocomplete="current-password"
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
                        </div>
                        <div class="tab-pane fade {{ $pestana === 'registro' ? 'show active' : '' }}" id="panel-registro" role="tabpanel" aria-labelledby="tab-registro">
                            <p class="mb-4">Completa tus datos para comprar en línea.</p>
                            <form action="{{ route('register.post') }}" method="POST">
                        @csrf
                        <input type="hidden" name="_formulario" value="registro">

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="inputName" class="form-label sc-label">Nombre completo *</label>
                                <input type="text"
                                       class="form-control sc-input @error('name') is-invalid @enderror"
                                       id="inputName"
                                       name="name"
                                       value="{{ old('name') }}"
                                       placeholder="Ej. Mario David Sandrez"
                                       required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputTelefono" class="form-label sc-label">Número telefónico</label>
                                <input type="tel"
                                       class="form-control sc-input @error('telefono') is-invalid @enderror"
                                       id="inputTelefono"
                                       name="telefono"
                                       value="{{ old('telefono') }}"
                                       placeholder="9988-XXXX">
                                @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputRtn" class="form-label sc-label">RTN <span class="text-muted fw-normal">(opcional)</span></label>
                                <input type="text"
                                       class="form-control sc-input @error('rtn') is-invalid @enderror"
                                       id="inputRtn"
                                       name="rtn"
                                       value="{{ old('rtn') }}"
                                       inputmode="numeric"
                                       placeholder="0801XXXXXXXXXX">
                                @error('rtn') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputFechaNacimiento" class="form-label sc-label">Fecha de nacimiento *</label>
                                <input type="date"
                                       class="form-control sc-input @error('fecha_nacimiento') is-invalid @enderror"
                                       id="inputFechaNacimiento"
                                       name="fecha_nacimiento"
                                       value="{{ old('fecha_nacimiento') }}"
                                       max="{{ now()->subDay()->format('Y-m-d') }}"
                                       required>
                                @error('fecha_nacimiento') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="inputEmail" class="form-label sc-label">Correo electrónico *</label>
                                <input type="email"
                                       class="form-control sc-input @error('email') is-invalid @enderror"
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
                                    <label for="inputPassword" class="form-label sc-label mb-0">Contraseña *</label>
                                    <button type="button"
                                            id="toggleRegisterPassword"
                                            data-toggle-password="inputPassword"
                                            class="btn btn-link text-dark p-0 small fw-bold text-uppercase"
                                            style="font-size: 12px;">
                                        Mostrar
                                    </button>
                                </div>
                                <input type="password"
                                       class="form-control sc-input mt-1 @error('password') is-invalid @enderror"
                                       id="inputPassword" autocomplete="new-password" minlength="5"
                                       name="password"
                                       placeholder="Mínimo 5 caracteres"
                                       required>
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <button type="submit" class="sc-cta-primary mt-3">
                            <span>Crear cuenta</span>
                            <i class="bi bi-arrow-right fs-5"></i>
                        </button>
                    </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <div class="sc-auth-benefits h-100">
                    <div>
                        <span class="badge bg-white text-dark rounded-0 fw-bold mb-3">SPORT CENTER CLUB</span>
                        <h2 class="mb-3">ENTRENA CON VENTAJA</h2>
                        <p class="mb-4" style="color: #c7c7c7;">Tu equipamiento deportivo, en un solo lugar.</p>
                        <ul class="list-unstyled d-grid gap-3 mb-4">
                            <li><i class="bi bi-check2-square me-2"></i> Gestiona tu carrito y tus pedidos.</li>
                            <li><i class="bi bi-check2-square me-2"></i> Guarda tus direcciones de entrega.</li>
                            <li><i class="bi bi-check2-square me-2"></i> Consulta y descarga tus facturas.</li>
                        </ul>
                    </div>
                    <a href="{{ route('catalogo.index') }}" class="sc-btn-white w-100 justify-content-between">Explorar catálogo <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>
