<?php

use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\ProductoController as AdminProductoController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\DisciplinaController;
use App\Http\Controllers\Admin\MarcaController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EstadisticasController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\CompraController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Api\UbicacionApiController;
use App\Http\Controllers\Admin\TallaController;
use App\Http\Controllers\Admin\ColorController;
use App\Http\Controllers\Admin\TiendaController;
use App\Http\Controllers\Admin\UsuarioController;
use Illuminate\Support\Facades\Route;

// Rutas públicas de la tienda (visitantes y clientes)
Route::get('/', [HomeController::class, 'index'])->name('inicio');
Route::post('/sucursal/seleccionar', [SucursalController::class, 'seleccionar'])->name('sucursal.seleccionar');
Route::view('/home-3d-demo', 'tienda.home-3d-demo')->name('home.3d.demo');

Route::get('/productos/{id}/imagen', [ProductoController::class, 'imagen'])->name('productos.imagen');
Route::get('/productos/{id}/stock', [ProductoController::class, 'consultarStock'])->name('productos.stock');
Route::get('/productos/{id}', [ProductoController::class, 'show'])->name('productos.show');

Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/catalogo/productos', [CatalogoController::class, 'listado'])->name('catalogo.listado');
Route::get('/catalogo/sugerencias', [CatalogoController::class, 'sugerencias'])->name('catalogo.sugerencias');

// Agregar al carrito
Route::post('/carrito/agregar', [CarritoController::class, 'agregar'])->name('carrito.agregar');

// Autenticación
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Rutas protegidas para clientes autenticados (Perfil, Carrito, Checkout y Facturación)
Route::middleware(['auth', 'rol:Cliente'])->group(function () {
    Route::get('/mi-perfil', [PerfilController::class, 'index'])->name('perfil.index');
    Route::put('/mi-perfil/datos', [PerfilController::class, 'actualizarDatos'])->name('perfil.datos.update');
    Route::put('/mi-perfil/fiscal', [PerfilController::class, 'actualizarFiscal'])->name('perfil.fiscal.update');
    Route::post('/mi-perfil/direcciones', [PerfilController::class, 'guardarDireccion'])->name('perfil.direcciones.store');
    Route::put('/mi-perfil/direcciones/{direccion}', [PerfilController::class, 'actualizarDireccion'])->name('perfil.direcciones.update');
    Route::patch('/mi-perfil/direcciones/{direccion}/principal', [PerfilController::class, 'marcarPrincipal'])->name('perfil.direcciones.principal');
    Route::delete('/mi-perfil/direcciones/{direccion}', [PerfilController::class, 'eliminarDireccion'])->name('perfil.direcciones.destroy');

    Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
    Route::patch('/carrito/actualizar', [CarritoController::class, 'actualizar'])->name('carrito.actualizar');
    Route::delete('/carrito/eliminar/{varianteId}', [CarritoController::class, 'eliminar'])->name('carrito.eliminar');
    Route::delete('/carrito/vaciar', [CarritoController::class, 'vaciar'])->name('carrito.vaciar');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout/procesar', [CheckoutController::class, 'procesar'])->name('checkout.procesar');
    Route::post('/checkout/verificar-transferencia', [CheckoutController::class, 'verificarTransferencia'])->middleware('throttle:30,1')->name('checkout.verificar-transferencia');
});

// Rutas compartidas entre Administrador y Operador
Route::prefix('admin')->name('admin.')->middleware(['auth', 'rol:Administrador,Operador,Bodeguero'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Inventario operativo
    Route::get('inventarios/listado', [InventarioController::class, 'listado'])->name('inventarios.listado');
    Route::get('inventarios/movimientos', [InventarioController::class, 'movimientos'])->name('inventarios.movimientos');
    Route::resource('inventarios', InventarioController::class)->only(['index', 'show'])->parameters(['inventarios' => 'variante']);
    Route::post('inventarios/{variante}/ajustar', [InventarioController::class, 'ajustar'])->name('inventarios.ajustar');
    Route::post('inventarios/{variante}/salida', [InventarioController::class, 'salida'])->name('inventarios.salida');
    Route::post('inventarios/{variante}/trasladar', [InventarioController::class, 'trasladar'])->name('inventarios.trasladar');

    // Consulta y recepción de compras / comprobantes
    Route::get('compras/listado', [CompraController::class, 'listado'])->name('compras.listado');
    Route::get('compras/catalogos', [CompraController::class, 'catalogos'])->name('compras.catalogos');
    Route::get('compras/mercancia/{proveedor}', [CompraController::class, 'mercancia'])->name('compras.mercancia');
    Route::get('compras/comparar/{producto}', [CompraController::class, 'comparar'])->name('compras.comparar');
    Route::post('compras/{compra}/recibir', [CompraController::class, 'recibir'])->name('compras.recibir');
    Route::get('compras/{compra}/comprobante', [CompraController::class, 'comprobante'])->name('compras.comprobante');
    Route::resource('compras', CompraController::class)->only(['index', 'show']);
});

// Rutas exclusivas de Administración
Route::prefix('admin')->name('admin.')->middleware(['auth', 'rol:Administrador'])->group(function () {
    Route::get('dashboard/estadisticas', [EstadisticasController::class, 'index'])->name('dashboard.estadisticas');
    Route::patch('configuraciones/stock-minimo', [ConfiguracionController::class, 'actualizarStockMinimo'])->name('configuraciones.stock-minimo');

    // Gestión de usuarios y roles
    Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::post('usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::put('usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::patch('usuarios/{usuario}/rol', [UsuarioController::class, 'actualizarRol'])->name('usuarios.rol');
    Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])->name('usuarios.estado');
    Route::delete('usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');

    Route::get('marcas/listado', [MarcaController::class, 'listado'])->name('marcas.listado');
    Route::resource('marcas', MarcaController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('categorias/listado', [CategoriaController::class, 'listado'])->name('categorias.listado');
    Route::resource('categorias', CategoriaController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('disciplinas/listado', [DisciplinaController::class, 'listado'])->name('disciplinas.listado');
    Route::resource('disciplinas', DisciplinaController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('tallas/listado', [TallaController::class, 'listado'])->name('tallas.listado');
    Route::resource('tallas', TallaController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('colores/listado', [ColorController::class, 'listado'])->name('colores.listado');
    Route::resource('colores', ColorController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['colores' => 'color']);

    // Administración de sucursales
    Route::get('tiendas/listado', [TiendaController::class, 'listado'])->name('tiendas.listado');
    Route::get('tiendas/departamentos', [TiendaController::class, 'departamentos'])->name('tiendas.departamentos');
    Route::get('tiendas/departamentos/{departamento}/municipios', [TiendaController::class, 'municipios'])->name('tiendas.municipios');
    Route::get('tiendas/{tienda}/productos', [TiendaController::class, 'productos'])->name('tiendas.productos');
    Route::resource('tiendas', TiendaController::class)->only(['index', 'show', 'store', 'update']);
    Route::patch('tiendas/{tienda}/estado', [TiendaController::class, 'cambiarEstado'])->name('tiendas.estado');

    // Administración de proveedores
    Route::get('proveedores/listado', [ProveedorController::class, 'listado'])->name('proveedores.listado');
    Route::get('proveedores/departamentos', [ProveedorController::class, 'departamentos'])->name('proveedores.departamentos');
    Route::get('proveedores/departamentos/{departamento}/municipios', [ProveedorController::class, 'municipios'])->name('proveedores.municipios');
    Route::get('proveedores/marcas-disponibles', [ProveedorController::class, 'marcasDisponibles'])->name('proveedores.marcas.disponibles');
    Route::get('proveedores/comparar/{producto}', [ProveedorController::class, 'compararCostos'])->name('proveedores.comparar');

    Route::resource('proveedores', ProveedorController::class)->only(['index', 'show', 'store', 'update'])->parameters(['proveedores' => 'proveedor']);
    Route::patch('proveedores/{proveedor}/estado', [ProveedorController::class, 'cambiarEstado'])->name('proveedores.estado');

    Route::put('proveedores/{proveedor}/marcas', [ProveedorController::class, 'actualizarMarcas'])->name('proveedores.marcas.update');
    Route::get('proveedores/{proveedor}/productos-disponibles', [ProveedorController::class, 'productosDisponibles'])->name('proveedores.productos.disponibles');
    Route::get('proveedores/{proveedor}/productos', [ProveedorController::class, 'productos'])->name('proveedores.productos');
    Route::post('proveedores/{proveedor}/productos', [ProveedorController::class, 'guardarProducto'])->name('proveedores.productos.store');
    Route::patch('proveedores/{proveedor}/productos/{producto}/estado', [ProveedorController::class, 'cambiarEstadoProducto'])->name('proveedores.productos.estado');

    // Administración de productos
    Route::get('productos/listado', [AdminProductoController::class, 'listado'])->name('productos.listado');
    Route::get('productos/catalogos', [AdminProductoController::class, 'catalogos'])->name('productos.catalogos');
    Route::resource('productos', AdminProductoController::class)->only(['index', 'show', 'store', 'update']);
    Route::patch('productos/{producto}/estado', [AdminProductoController::class, 'cambiarEstado'])->name('productos.estado');
    Route::get('productos/{producto}/variantes', [AdminProductoController::class, 'variantes'])->name('productos.variantes');
    Route::get('productos/{producto}/proveedores', [AdminProductoController::class, 'proveedores'])->name('productos.proveedores');
    Route::post('productos/{producto}/variantes', [AdminProductoController::class, 'guardarVariante'])->name('productos.variantes.store');
    Route::put('productos/{producto}/variantes/{variante}', [AdminProductoController::class, 'actualizarVariante'])->name('productos.variantes.update');
    Route::patch('productos/{producto}/variantes/{variante}/estado', [AdminProductoController::class, 'cambiarEstadoVariante'])->name('productos.variantes.estado');

    // Archivos de las imágenes de productos
    Route::get('productos/{producto}/multimedia', [AdminProductoController::class, 'multimedia'])->name('productos.multimedia');
    Route::post('productos/{producto}/imagen', [AdminProductoController::class, 'guardarImagen'])->name('productos.imagen.store');
    Route::post('productos/{producto}/modelo-3d', [AdminProductoController::class, 'guardarModelo3D'])->name('productos.modelo3d.store');
    Route::delete('productos/{producto}/modelo-3d', [AdminProductoController::class, 'retirarModelo3D'])->name('productos.modelo3d.destroy');

    // Operaciones financieras y de gestión de compras exclusivas de administración
    Route::get('compras/cuentas-bancarias', [CompraController::class, 'cuentasBancarias'])->name('compras.cuentas-bancarias');
    Route::post('compras/{compra}/generar-transferencia', [CompraController::class, 'generarTransferencia'])->name('compras.generar-transferencia');
    Route::post('compras/{compra}/pagar', [CompraController::class, 'pagar'])->name('compras.pagar');
    Route::resource('compras', CompraController::class)->only(['store', 'update']);
    Route::patch('compras/{compra}/anular', [CompraController::class, 'anular'])->name('compras.anular');
    Route::get('tesoreria/referencias', [\App\Http\Controllers\Admin\TesoreriaController::class, 'referencias'])->name('tesoreria.referencias');

});

// Redirección unificada de /operador/dashboard al dashboard compartido
Route::get('/operador/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'rol:Operador,Administrador,Bodeguero,Vendedor'])
    ->name('operador.dashboard');

// Pedidos y facturación
Route::middleware(['auth', 'rol:Cliente,Administrador,Operador,Vendedor,Bodeguero'])->group(function () {
    Route::get('/pedidos', [\App\Http\Controllers\PedidoController::class, 'index'])->name('pedidos.index');
    Route::get('/factura-sar/{id?}', [FacturaController::class, 'show'])->middleware('rol:Cliente,Administrador,Operador,Vendedor')->name('factura.sar');
});

Route::middleware(['auth', 'rol:Administrador,Operador,Bodeguero'])->group(function () {
    Route::patch('/pedidos/{pedido}/estado', [\App\Http\Controllers\PedidoController::class, 'actualizarEstado'])->name('pedidos.estado');
});

// API de Ubicaciones
Route::prefix('api/ubicacion')->name('api.ubicacion.')->group(function () {
    Route::get('/reverse', [UbicacionApiController::class, 'reverse'])->name('reverse');
    Route::get('/catalogo', [UbicacionApiController::class, 'catalogo'])->name('catalogo');
    Route::get('/direcciones', [UbicacionApiController::class, 'misDirecciones'])->middleware(['auth','rol:Cliente'])->name('direcciones.index');
    Route::post('/direcciones', [UbicacionApiController::class, 'guardarDireccion'])->middleware(['auth','rol:Cliente'])->name('direcciones.store');
});

require __DIR__ . '/cumplimiento.php';
