<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Sport Center')</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.ico') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/styles.css') }}" rel="stylesheet">
    <link href="{{ asset('css/carrito-offcanvas.css') }}" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;700&family=Barlow+Condensed:wght@700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/tienda-ad.css') }}" rel="stylesheet">
    <link href="{{ asset('css/navbar-smart.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 sc-font" data-carrito-fallback-img="{{ asset('img/productos/no-disponible.jpg') }}">
    @php
        $servicioSucursal = app(\App\Services\SucursalService::class);
        $sucursalesDisponibles = $servicioSucursal->disponibles();
        $sucursalActual = $servicioSucursal->actual();
        $carritoSesion = app(\App\Services\CarritoService::class)->actual();
        $cantidadCarrito = collect($carritoSesion)->sum('cantidad');
    @endphp

    <div class="sc-promo text-center px-2">
        Envíos a todo Honduras | Nueva temporada ya disponible
    </div>

    <header class="sc-header" data-smart-header>
        <div class="container-fluid px-3 px-xl-4">
            <nav class="sc-utility" aria-label="Enlaces de ayuda">
                <form action="{{ route('sucursal.seleccionar') }}" method="POST" class="d-flex align-items-center gap-2">
                    @csrf
                    <i class="bi bi-geo-alt"></i>
                    <select name="tienda_id" class="form-select form-select-sm w-auto" aria-label="Seleccionar sucursal" onchange="this.form.submit()">
                        @foreach ($sucursalesDisponibles as $sucursal)
                            <option value="{{ $sucursal->id }}" @selected($sucursalActual->id == $sucursal->id)>{{ $sucursal->nombre }}</option>
                        @endforeach
                    </select>
                </form>
                <a href="{{ route('catalogo.index') }}">catálogo</a>
                <a href="{{ route('pedidos.index') }}">Mis pedidos</a>
                @if(Auth::user()?->role?->nombre === 'Cliente')
                    <a href="{{ route('facturas.cliente.index') }}">Mis facturas</a>
                @endif
                @guest
                    <a href="{{ route('login') }}">iniciar sesión</a>
                @endguest
                @auth
                    <span style="font-size:12px;">hola, {{ Auth::user()->name }}</span>
                @endauth
            </nav>

            <div class="sc-mainrow">
                <a class="sc-brand" href="{{ url('/') }}">
                    <i class="bi bi-lightning-charge-fill"></i> Sport Center
                </a>

                <button class="sc-icon-btn sc-burger" type="button" data-bs-toggle="collapse"
                        data-bs-target="#menuPrincipal" aria-controls="menuPrincipal"
                        aria-expanded="false" aria-label="Mostrar menú">
                    <i class="bi bi-list"></i>
                </button>

                <div class="collapse sc-collapse" id="menuPrincipal">
                    <ul class="sc-nav">
                        <li><a class="sc-bold {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}" @if(request()->is('/')) aria-current="page" @endif>Inicio</a></li>
                        <li><a class="sc-bold" href="{{ route('catalogo.index', ['genero' => 'Mujer']) }}">Mujer</a></li>
                        <li><a class="sc-bold" href="{{ route('catalogo.index', ['genero' => 'Hombre']) }}">Hombre</a></li>
                        <li><a href="{{ route('catalogo.index', ['categoria' => 'Accesorios']) }}">Accesorios</a></li>
                        <li><a class="sc-sale" href="{{ route('catalogo.index', ['ofertas' => 1]) }}">Ofertas</a></li>
                        <li class="dropdown">
                            <a class="sc-nav-toggle" id="menuDisciplinas" href="{{ route('catalogo.index') }}" role="button"
                               data-bs-toggle="dropdown" aria-expanded="false">Disciplinas</a>
                            <ul class="dropdown-menu" aria-labelledby="menuDisciplinas" style="max-height: 320px; overflow-y: auto;">
                                @foreach ($disciplinasMenu as $nombreDisciplina)
                                    <li><a class="dropdown-item" href="{{ route('catalogo.index', ['disciplina' => $nombreDisciplina]) }}">{{ $nombreDisciplina }}</a></li>
                                @endforeach
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item fw-bold" href="{{ route('catalogo.index') }}">Ver todo el catálogo</a></li>
                            </ul>
                        </li>
                    </ul>

                    <form class="sc-search d-none d-xl-flex position-relative" role="search" action="{{ route('catalogo.index') }}" method="GET" data-sugerencias="{{ route('catalogo.sugerencias') }}">
                        <input type="search" name="q" maxlength="100" placeholder="Buscar" aria-label="Buscar" autocomplete="off" value="{{ request('q') }}">
                        <button type="submit" aria-label="Buscar"><i class="bi bi-search"></i></button>
                        <div class="position-absolute top-100 start-0 w-100 bg-white border shadow-sm z-3 d-none" data-resultados-busqueda></div>
                    </form>
                </div>

                <div class="sc-actions">
                    @guest
                        <a class="sc-icon-btn" href="{{ route('login') }}" title="Iniciar sesión" aria-label="Iniciar sesión">
                            <i class="bi bi-person"></i>
                        </a>
                    @endguest
                    @auth
                        <div class="dropdown">
                            <button class="sc-icon-btn dropdown-toggle" type="button" id="menuUsuario" data-bs-toggle="dropdown" aria-expanded="false" title="Mi cuenta" aria-label="Mi cuenta">
                                <i class="bi bi-person-fill"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="menuUsuario">
                                <li><h6 class="dropdown-header">{{ Auth::user()->name }}</h6></li>
                                <li><hr class="dropdown-divider"></li>
                                @if(Auth::user()->role?->nombre === 'Cliente')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('perfil.index') }}">
                                            <i class="bi bi-person-gear me-2"></i>Mi perfil
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('pedidos.index') }}">
                                            <i class="bi bi-bag-check me-2"></i>Mis pedidos
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item {{ request()->routeIs('facturas.cliente.*') ? 'active' : '' }}" href="{{ route('facturas.cliente.index') }}">
                                            <i class="bi bi-receipt me-2"></i>Mis facturas
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                @elseif(Auth::user()->role?->nombre === 'Administrador')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                            <i class="bi bi-speedometer2 me-2"></i>Panel administrativo
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                @elseif(Auth::user()->role?->nombre === 'Operador')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operador.dashboard') }}">
                                            <i class="bi bi-speedometer2 me-2"></i>Panel de operaciones
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                @endif
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item"><i class="bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @endauth

                    <a class="sc-icon-btn"
                       href="{{ route('carrito.index') }}"
                       data-bs-toggle="offcanvas"
                       data-bs-target="#carritoOffcanvas"
                       aria-controls="carritoOffcanvas"
                       aria-label="Carrito">
                        <i class="bi bi-bag"></i>
                        <span id="navbar-carrito-badge" class="sc-cart-badge">{{ $cantidadCarrito }}</span>
                    </a>
                </div>
            </div>

            <div class="d-xl-none border-top py-2">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 small mb-2">
                    @auth
                        <span class="text-secondary">Hola, {{ Auth::user()->name }}</span>
                    @endauth
                    @guest
                        <a href="{{ route('login') }}" class="text-dark text-decoration-none">Iniciar sesión</a>
                    @endguest
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('catalogo.index') }}" class="text-dark text-decoration-none">Catálogo</a>
                        @auth
                            @if(Auth::user()->role?->nombre === 'Cliente')
                                <a href="{{ route('perfil.index') }}" class="text-dark text-decoration-none">Mi perfil</a>
                                <a href="{{ route('facturas.cliente.index') }}" class="text-dark text-decoration-none">Mis facturas</a>
                            @endif
                        @endauth
                        <a href="{{ route('pedidos.index') }}" class="text-dark text-decoration-none">Mis pedidos</a>
                    </div>
                </div>

                <form action="{{ route('sucursal.seleccionar') }}" method="POST" class="d-flex align-items-center gap-2 mb-2">
                    @csrf
                    <i class="bi bi-geo-alt"></i>
                    <select name="tienda_id" class="form-select form-select-sm flex-grow-1" aria-label="Seleccionar sucursal" onchange="this.form.submit()">
                        @foreach ($sucursalesDisponibles as $sucursal)
                            <option value="{{ $sucursal->id }}" @selected($sucursalActual->id == $sucursal->id)>{{ $sucursal->nombre }}</option>
                        @endforeach
                    </select>
                </form>

                <form class="sc-search d-flex w-100 m-0 position-relative" role="search" action="{{ route('catalogo.index') }}" method="GET" data-sugerencias="{{ route('catalogo.sugerencias') }}">
                    <input type="search" name="q" maxlength="100" placeholder="Buscar productos" aria-label="Buscar" autocomplete="off" value="{{ request('q') }}">
                    <button type="submit" aria-label="Buscar"><i class="bi bi-search"></i></button>
                    <div class="position-absolute top-100 start-0 w-100 bg-white border shadow-sm z-3 d-none" data-resultados-busqueda></div>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    @include('componentes.carrito-offcanvas')

    <footer class="sc-footer py-5 mt-auto">
        <div class="container px-4 px-lg-5">
            <div class="row gy-4">
                <div class="col-12 col-md-4">
                    <h5 class="fw-bolder">Sport Center</h5>
                    <p class="text-white-50 mb-0">Ropa y calzado deportivo para Fútbol, Running, Basketball y Gimnasio.</p>
                </div>
                <div class="col-6 col-md-4">
                    <h6 class="fw-bolder">Tienda</h6>
                    <ul class="list-unstyled mb-0">
                        <li><a class="text-white-50 text-decoration-none" href="{{ route('catalogo.index', ['genero' => 'Mujer']) }}">Mujer</a></li>
                        <li><a class="text-white-50 text-decoration-none" href="{{ route('catalogo.index', ['genero' => 'Hombre']) }}">Hombre</a></li>
                        <li><a class="text-white-50 text-decoration-none" href="{{ route('catalogo.index', ['categoria' => 'Accesorios']) }}">Accesorios</a></li>
                        <li><a class="text-white-50 text-decoration-none" href="{{ route('catalogo.index', ['ofertas' => 1]) }}">Ofertas</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-4">
                    <h6 class="fw-bolder">Nuestras sedes</h6>
                    <p class="text-white-50 mb-1">Tegucigalpa, Boulevard Morazán</p>
                    <p class="text-white-50 mb-0">San Pedro Sula, Zona comercial</p>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <p class="m-0 text-center text-white-50 small">&copy; 2026 Sport Center | ISC-305 Programación Web | UNAH</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/scripts.js') }}"></script>
    <script src="{{ asset('js/carrito-layout.js') }}"></script>
    <script src="{{ asset('js/navbar-smart.js') }}"></script>
    <script src="{{ asset('js/buscador-navbar.js') }}"></script>
    @stack('scripts')
</body>
</html>