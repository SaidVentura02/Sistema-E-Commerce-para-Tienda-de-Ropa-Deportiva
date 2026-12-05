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
</head>
<body class="d-flex flex-column min-vh-100 sc-font">
    @php
        $carritoSesion = session('carrito', []);
        $cantidadCarrito = collect($carritoSesion)->sum('cantidad');
    @endphp

    <div class="sc-promo">
        Envíos a todo Honduras | Nueva temporada ya disponible
    </div>

    <header class="sc-header">
        <div class="container-fluid px-3 px-xl-4">
            <nav class="sc-utility" aria-label="Enlaces de ayuda">
                <a href="{{ route('catalogo.index') }}">catálogo</a>
                <a href="{{ route('carrito.index') }}">pedidos y carrito</a>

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
                            <a class="sc-nav-toggle" id="menuDisciplinas" href="#" role="button"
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

                    <form class="sc-search" role="search" action="{{ route('catalogo.index') }}" method="GET">
                        <input type="search" name="q" maxlength="100" placeholder="Buscar" aria-label="Buscar">
                        <button type="submit" aria-label="Buscar"><i class="bi bi-search"></i></button>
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
    <script>
        window.actualizarContadorCarrito = function (total) {
            const badge = document.getElementById('navbar-carrito-badge');
            if (badge && typeof total !== 'undefined') {
                badge.textContent = total;
            }
        };

        window.sincronizarCarritoOffcanvas = function (data, abrirPanel = true) {
            if (!data || !data.resumen) return;

            const items = Array.isArray(data.carrito) ? data.carrito : [];
            const units = Number(data.resumen.unidades || 0);
            const subtotal = Number(data.resumen.subtotal || 0);
            const formatter = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            window.actualizarContadorCarrito(units);
            document.querySelectorAll('[data-cart-count]').forEach(el => { el.textContent = units; });

            const list = document.getElementById('drawer-list');
            if (list) {
                list.replaceChildren();
                items.forEach(item => {
                    const card = document.createElement('article');
                    card.className = 'drawer-product';

                    const imageBox = document.createElement('div');
                    imageBox.className = 'drawer-product-img';
                    const img = document.createElement('img');
                    img.src = item.imagen || "{{ asset('img/productos/no-disponible.jpg') }}";
                    img.alt = item.nombre;
                    img.style.objectFit = 'contain';
                    img.addEventListener('error', () => {
                        imageBox.replaceChildren();
                        const fallback = document.createElement('i');
                        fallback.className = 'bi bi-bag';
                        imageBox.appendChild(fallback);
                    });
                    imageBox.appendChild(img);
                    card.appendChild(imageBox);

                    const info = document.createElement('div');
                    const cat = document.createElement('span');
                    cat.className = 'drawer-product-category';
                    cat.textContent = item.categoria || 'Deportivo';

                    const title = document.createElement('h3');
                    title.textContent = item.nombre;

                    const meta = document.createElement('p');
                    meta.className = 'drawer-product-meta';
                    meta.textContent = `Talla ${item.talla} · ${item.color} · ${item.tienda_nombre || ''}`;

                    const price = document.createElement('div');
                    price.className = 'drawer-product-price';
                    price.textContent = 'L ' + formatter.format(Number(item.precio) * Number(item.cantidad));

                    const qtyText = document.createElement('div');
                    qtyText.className = 'small text-muted mt-1';
                    qtyText.textContent = `Cantidad: ${item.cantidad}`;

                    info.append(cat, title, meta, price, qtyText);
                    card.appendChild(info);
                    list.appendChild(card);
                });
            }

            const labelArt = document.getElementById('drawer-articulos-label');
            if (labelArt) {
                labelArt.textContent = `${units} ${units === 1 ? 'artículo' : 'artículos'} en tu compra`;
            }

            const labelSub = document.getElementById('drawer-subtotal');
            if (labelSub) {
                labelSub.textContent = 'L ' + formatter.format(subtotal);
            }

            const emptyBox = document.getElementById('drawer-empty');
            if (emptyBox) {
                emptyBox.classList.toggle('d-none', items.length !== 0);
            }

            const sucursalesBox = document.getElementById('drawer-sucursales');
            if (sucursalesBox) {
                const tiendasUnicas = new Set(items.map(i => i.tienda_id));
                sucursalesBox.classList.toggle('d-none', tiendasUnicas.size <= 1);
            }

            const checkoutBtn = document.getElementById('drawer-checkout');
            if (checkoutBtn) {
                checkoutBtn.setAttribute('aria-disabled', items.length === 0 ? 'true' : 'false');
                checkoutBtn.tabIndex = items.length === 0 ? -1 : 0;
            }

            const panel = document.getElementById('carritoOffcanvas');
            if (abrirPanel && panel && window.bootstrap) {
                bootstrap.Offcanvas.getOrCreateInstance(panel).show();
            }
        };
    </script>
    @stack('scripts')
</body>
</html>