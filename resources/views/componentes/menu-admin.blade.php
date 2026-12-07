<!--Menu para el paneld de admin y con algunos para operador-->

@if(Auth::user()->role?->nombre === 'Administrador')
<a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : ''}}" href="{{ route('admin.dashboard') }}">
    <i class="bi bi-grid-1x2-fill"></i>Resumen general</a>

<div class="sidebar-section mt-2">
    CATÁLOGOS Admin
</div>
<a class="sidebar-link {{ request()->routeIs('admin.marcas.*') ? 'active' : ''}}" href="{{ route('admin.marcas.index') }}">
    <i class="bi bi-tags"></i>Marcas</a>
<a class="sidebar-link {{ request()->routeIs('admin.categorias.*') ? 'active' : '' }}" href="{{ route('admin.categorias.index') }}">
    <i class="bi bi-grid"></i>Categorías</a>
<a class="sidebar-link {{ request()->routeIs('admin.disciplinas.*') ? 'active' : ''}}" href="{{ route('admin.disciplinas.index') }}">
    <i class="bi bi-trophy"></i> Disciplinas</a>
<a class="sidebar-link {{ request()->routeIs('admin.tallas.*') ? 'active' : '' }}" href="{{ route('admin.tallas.index') }}">
   <i class="bi bi-rulers"></i>Tallas</a>
<a class="sidebar-link {{ request()->routeIs('admin.colores.*') ? 'active' : '' }}" href="{{ route('admin.colores.index') }}">
    <i class="bi bi-palette"></i>Colores</a>

<div class="sidebar-section mt-2">
    OPERACIONES
</div>
<a class="sidebar-link {{ request()->routeIs('admin.tiendas.*') ? 'active' : '' }}" href="{{ route('admin.tiendas.index') }}">
    <i class="bi bi-shop"></i>Sucursales</a>
<a class="sidebar-link {{ request()->routeIs('admin.proveedores.*') ? 'active' : '' }}" href="{{ route('admin.proveedores.index') }}">
    <i class="bi bi-truck"></i>Proveedores</a>
<a class="sidebar-link {{ request()->routeIs('admin.productos.*') ? 'active' : '' }}" href="{{ route('admin.productos.index') }}">
    <i class="bi bi-box-seam"></i>Productos</a>
<a class="sidebar-link {{ request()->routeIs('pedidos.*') ? 'active' : '' }}" href="{{ route('pedidos.index') }}">
    <i class="bi bi-bag-check"></i>Pedidos</a>
<a class="sidebar-link {{ request()->routeIs('admin.inventarios.*') ? 'active' : '' }}" href="{{ route('admin.inventarios.index') }}">
    <i class="bi bi-boxes"></i>Inventario</a>
<a class="sidebar-link {{ request()->routeIs('admin.compras.*') ? 'active' : '' }}" href="{{ route('admin.compras.index') }}">
    <i class="bi bi-bag-plus"></i>Compras</a>
<a class="sidebar-link {{ request()->routeIs('admin.tesoreria.*') ? 'active' : '' }}" href="{{ route('admin.tesoreria.referencias') }}">
    <i class="bi bi-wallet2"></i>Tesorería</a>

<div class="sidebar-section mt-2">
    SEGURIDAD Y REPORTES
</div>
<a class="sidebar-link {{ request()->routeIs('admin.usuarios.*') ? 'active' : '' }}" href="{{ route('admin.usuarios.index') }}">
    <i class="bi bi-people"></i>Usuarios y roles</a>
<a class="sidebar-link" href="{{ route('admin.dashboard') }}#ventas">
    <i class="bi bi-graph-up-arrow"></i>Reportes de ventas</a>
<a class="sidebar-link" href="{{ route('admin.dashboard') }}#actividad">
   <i class="bi bi-clock-history"></i>Actividad reciente </a>

@elseif(in_array(Auth::user()->role?->nombre, ['Operador','Bodeguero'], true))
    <a class="sidebar-link {{ request()->routeIs('operador.dashboard') ? 'active' : '' }}" href="{{ route('operador.dashboard') }}">
        <i class="bi bi-grid-1x2-fill"></i>Resumen general</a>

    <div class="sidebar-section mt-2">
        OPERACIONES
    </div>
    <a class="sidebar-link {{ request()->routeIs('pedidos.*') ? 'active' : '' }}" href="{{ route('pedidos.index') }}">
        <i class="bi bi-bag-check"></i>Pedidos</a>
    <a class="sidebar-link {{ request()->routeIs('admin.inventarios.*') ? 'active' : '' }}" href="{{ route('admin.inventarios.index') }}">
        <i class="bi bi-boxes"></i>Inventario</a>
    <a class="sidebar-link {{ request()->routeIs('admin.compras.*') ? 'active' : '' }}" href="{{ route('admin.compras.index') }}">
        <i class="bi bi-bag-plus"></i>Compras</a>
@endif

@if(auth()->user()->role?->nombre === 'Vendedor')
<a class="sidebar-link" href="{{ route('pedidos.index') }}"><i class="bi bi-bag-check"></i>Pedidos</a>
@endif
@if(in_array(auth()->user()->role?->nombre,['Administrador','Operador','Vendedor','Bodeguero'],true))
<a class="sidebar-link {{ request()->routeIs('admin.inventarios.matriz*') ? 'active' : '' }}" href="{{ route('admin.inventarios.matriz') }}"><i class="bi bi-grid-3x3-gap"></i>Matriz de inventario</a>
@endif
@if(in_array(auth()->user()->role?->nombre,['Administrador','Operador','Vendedor'],true))
<a class="sidebar-link {{ request()->routeIs('admin.facturas.historial') ? 'active' : '' }}" href="{{ route('admin.facturas.historial') }}"><i class="bi bi-receipt"></i>Historial SAR</a>
@endif
@if(auth()->user()->role?->nombre === 'Administrador')
<a class="sidebar-link {{ request()->routeIs('admin.galeria.*') ? 'active' : '' }}" href="{{ route('admin.galeria.index') }}"><i class="bi bi-images"></i>Galería y temporada</a>
@endif
