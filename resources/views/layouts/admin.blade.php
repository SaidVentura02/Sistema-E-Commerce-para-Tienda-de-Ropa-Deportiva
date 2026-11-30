<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Administración') | Sport Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body class="admin-body">
    @php
        $esAdministrador = Auth::user()->role?->nombre === 'Administrador';
        $rutaPanel = $esAdministrador
            ? 'admin.dashboard'
            : 'operador.dashboard';
        $nombrePanel = $esAdministrador
            ? 'Centro de Administración'
            : 'Centro de Operaciones';
    @endphp
    <div class="admin-shell">
        {{-- Barra lateral para escritorio --}}
        <aside class="admin-sidebar d-none d-lg-flex flex-column overflow-auto" aria-label="Navegación administrativa">
            <a href="{{ route($rutaPanel) }}" class="brand-mark text-decoration-none">
                <span class="brand-symbol"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i></span>
                <span><strong>Sport Center</strong><small>{{ $nombrePanel }}</small></span>
            </a>
            <div class="sidebar-section">MENÚ PRINCIPAL</div>
            <!--solo para usar el menu-admin-->
            <nav class="sidebar-links" aria-label="Secciones del panel">
                @include('componentes.menu-admin')
            </nav>
            <div class="sidebar-bottom mt-auto">
                <div class="sidebar-help"><i class="bi bi-stars"></i><span><strong>Tu tienda, en movimiento.</strong><small>Panel de control</small></span></div>
                <div class="sidebar-user"><span class="avatar-mini"><i class="bi bi-person-fill"></i></span><span><strong>{{ Auth::user()->name }}</strong><small>{{ Auth::user()->email }}</small><small class="text-lime">{{ Auth::user()->role->nombre }}</small></span></div></div>
        </aside>

        {{-- Menú móvil: Bootstrap lo abre y lo cierra sin JavaScript propio --}}
        <div class="offcanvas offcanvas-start mobile-sidebar text-bg-dark" tabindex="-1" id="menuAdmin" aria-labelledby="menuAdminTitulo">
            <div class="offcanvas-header">
                <h2 class="offcanvas-title fs-5" id="menuAdminTitulo">Sport Center <span class="text-lime">{{ $nombrePanel }}</span></h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar menú"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column">
                <!--solo para usar el menu-admin; no repetir codigo basicamente-->
                <nav class="sidebar-links" aria-label="Navegación móvil">
                    @include('componentes.menu-admin')
                </nav>
                <div class="sidebar-help mt-auto"><i class="bi bi-stars"></i><span><strong>Tu tienda, en movimiento.</strong><small>Panel de control</small></span></div>
                <div class="sidebar-user mt-3"><span class="avatar-mini"><i class="bi bi-person-fill"></i></span><span><strong>{{ Auth::user()->name }}</strong><small>{{ Auth::user()->email }}</small><small class="text-lime">{{ Auth::user()->role->nombre }}</small></span></div>
            </div>
        </div>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="icon-button d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#menuAdmin" aria-controls="menuAdmin" aria-label="Abrir menú"><i class="bi bi-list fs-4"></i></button>
                    <span class="topbar-location"><i class="bi bi-circle-fill small-dot"></i>{{ $esAdministrador ? 'PANEL ADMINISTRATIVO' : 'PANEL DE OPERACIONES' }}<span class="topbar-divider">/</span><strong>Vista general</strong></span>
                </div>
                <div class="d-flex align-items-center gap-2 gap-sm-3">
                    <span class="demo-indicator d-none d-lg-inline-flex"><i class="bi bi-person-fill"></i>{{ Auth::user()->name }}<span class="text-muted">|</span>{{ Auth::user()->role->nombre }}</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-danger rounded-pill">Cerrar sesión</button>
                    </form>
                </div>
            </header>
            <main class="admin-content" id="contenido-principal">
                @yield('content')
            </main>
            <footer class="admin-footer"><span>Sport Center · Proyecto académico ISC-305</span><span>Diseñado con Laravel Blade + Bootstrap 5</span></footer>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
