<?php


use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\ProductoController as AdminProductoController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\DisciplinaController;
use App\Http\Controllers\Admin\MarcaController;
use App\Http\Controllers\Admin\DashboardController;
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

// Rutas protegidas para clientes autenticados (Carrito, Checkout y Facturación)
Route::middleware(['auth', 'rol:Cliente'])->group(function () {
    Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
    Route::patch('/carrito/actualizar', [CarritoController::class, 'actualizar'])->name('carrito.actualizar');
    Route::delete('/carrito/eliminar/{varianteId}', [CarritoController::class, 'eliminar'])->name('carrito.eliminar');
    Route::delete('/carrito/vaciar', [CarritoController::class, 'vaciar'])->name('carrito.vaciar');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout/procesar', [CheckoutController::class, 'procesar'])->name('checkout.procesar');
    Route::post('/checkout/verificar-transferencia', [CheckoutController::class, 'verificarTransferencia'])->middleware('throttle:30,1')->name('checkout.verificar-transferencia');

});

// Panel de Administración
Route::prefix('admin')->name('admin.')->middleware(['auth', 'rol:Administrador'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::patch('configuraciones/stock-minimo', [ConfiguracionController::class, 'actualizarStockMinimo'])->name('configuraciones.stock-minimo');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('marcas', [MarcaController::class, 'index'])->name('marcas.index');
    Route::get('marcas/listado', [MarcaController::class, 'listado'])->name('marcas.listado');
    Route::post('marcas', [MarcaController::class, 'store'])->name('marcas.store');
    Route::put('marcas/{marca}', [MarcaController::class, 'update'])->name('marcas.update');
    Route::delete('marcas/{marca}', [MarcaController::class, 'destroy'])->name('marcas.destroy');

    Route::get('categorias', [CategoriaController::class, 'index'])->name('categorias.index');
    Route::get('categorias/listado', [CategoriaController::class, 'listado'])->name('categorias.listado');
    Route::post('categorias', [CategoriaController::class, 'store'])->name('categorias.store');
    Route::put('categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');
    Route::delete('categorias/{categoria}', [CategoriaController::class, 'destroy'])->name('categorias.destroy');

    Route::get('disciplinas', [DisciplinaController::class, 'index'])->name('disciplinas.index');
    Route::get('disciplinas/listado', [DisciplinaController::class, 'listado'])->name('disciplinas.listado');
    Route::post('disciplinas', [DisciplinaController::class, 'store'])->name('disciplinas.store');
    Route::put('disciplinas/{disciplina}', [DisciplinaController::class, 'update'])->name('disciplinas.update');
    Route::delete('disciplinas/{disciplina}', [DisciplinaController::class, 'destroy'])->name('disciplinas.destroy');

    Route::get('tallas', [TallaController::class, 'index'])->name('tallas.index');
    Route::get('tallas/listado', [TallaController::class, 'listado'])->name('tallas.listado');
    Route::post('tallas', [TallaController::class, 'store'])->name('tallas.store');
    Route::put('tallas/{talla}', [TallaController::class, 'update'])->name('tallas.update');
    Route::delete('tallas/{talla}', [TallaController::class, 'destroy'])->name('tallas.destroy');

    Route::get('colores', [ColorController::class, 'index'])->name('colores.index');
    Route::get('colores/listado', [ColorController::class, 'listado'])->name('colores.listado');
    Route::post('colores', [ColorController::class, 'store'])->name('colores.store');
    Route::put('colores/{color}', [ColorController::class, 'update'])->name('colores.update');
    Route::delete('colores/{color}', [ColorController::class, 'destroy'])->name('colores.destroy');


    // Administración de sucursales
    Route::get('tiendas', [TiendaController::class, 'index'])->name('tiendas.index');
    Route::get('tiendas/listado', [TiendaController::class, 'listado'])->name('tiendas.listado');
    Route::get('tiendas/departamentos', [TiendaController::class, 'departamentos'])->name('tiendas.departamentos');
    Route::get('tiendas/departamentos/{departamento}/municipios', [TiendaController::class, 'municipios'])->name('tiendas.municipios');
    Route::get('tiendas/{tienda}/productos', [TiendaController::class, 'productos'])->name('tiendas.productos');
    Route::get('tiendas/{tienda}', [TiendaController::class, 'show'])->name('tiendas.show');
    Route::post('tiendas', [TiendaController::class, 'store'])->name('tiendas.store');
    Route::put('tiendas/{tienda}', [TiendaController::class, 'update'])->name('tiendas.update');
    Route::patch('tiendas/{tienda}/estado', [TiendaController::class, 'cambiarEstado'])->name('tiendas.estado');

    // Administración de proveedores
    Route::get('proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
    Route::get('proveedores/listado', [ProveedorController::class, 'listado'])->name('proveedores.listado');
    Route::get('proveedores/departamentos', [ProveedorController::class, 'departamentos'])->name('proveedores.departamentos');
    Route::get('proveedores/departamentos/{departamento}/municipios', [ProveedorController::class, 'municipios'])->name('proveedores.municipios');
    Route::get('proveedores/marcas-disponibles', [ProveedorController::class, 'marcasDisponibles'])->name('proveedores.marcas.disponibles');
    Route::get('proveedores/comparar/{producto}', [ProveedorController::class, 'compararCostos'])->name('proveedores.comparar');

    Route::get('proveedores/{proveedor}', [ProveedorController::class, 'show'])->name('proveedores.show');
    Route::post('proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
    Route::put('proveedores/{proveedor}', [ProveedorController::class, 'update'])->name('proveedores.update');
    Route::patch('proveedores/{proveedor}/estado', [ProveedorController::class, 'cambiarEstado'])->name('proveedores.estado');

    Route::put('proveedores/{proveedor}/marcas', [ProveedorController::class, 'actualizarMarcas'])->name('proveedores.marcas.update');
    Route::get('proveedores/{proveedor}/productos-disponibles', [ProveedorController::class, 'productosDisponibles'])->name('proveedores.productos.disponibles');
    Route::get('proveedores/{proveedor}/productos', [ProveedorController::class, 'productos'])->name('proveedores.productos');
    Route::post('proveedores/{proveedor}/productos', [ProveedorController::class, 'guardarProducto'])->name('proveedores.productos.store');
    Route::patch('proveedores/{proveedor}/productos/{producto}/estado', [ProveedorController::class, 'cambiarEstadoProducto'])->name('proveedores.productos.estado');

    // Administración de productos
    Route::get('productos', [AdminProductoController::class, 'index'])->name('productos.index');
    Route::get('productos/listado', [AdminProductoController::class, 'listado'])->name('productos.listado');
    Route::get('productos/catalogos', [AdminProductoController::class, 'catalogos'])->name('productos.catalogos');
    Route::get('productos/{producto}', [AdminProductoController::class, 'show'])->name('productos.show');
    Route::post('productos', [AdminProductoController::class, 'store'])->name('productos.store');
    Route::put('productos/{producto}', [AdminProductoController::class, 'update'])->name('productos.update');
    Route::patch('productos/{producto}/estado', [AdminProductoController::class, 'cambiarEstado'])->name('productos.estado');
    Route::get('productos/{producto}/variantes', [AdminProductoController::class, 'variantes'])->name('productos.variantes');
    Route::get('productos/{producto}/proveedores', [AdminProductoController::class, 'proveedores'])->name('productos.proveedores');
    Route::post('productos/{producto}/variantes', [AdminProductoController::class, 'guardarVariante'])->name('productos.variantes.store');
    Route::put('productos/{producto}/variantes/{variante}', [AdminProductoController::class, 'actualizarVariante'])->name('productos.variantes.update');
    Route::patch('productos/{producto}/variantes/{variante}/estado', [AdminProductoController::class, 'cambiarEstadoVariante'])->name('productos.variantes.estado');
    // Archivos de las imagenes de productos
    Route::get('productos/{producto}/multimedia', [AdminProductoController::class, 'multimedia'])->name('productos.multimedia');
    Route::post('productos/{producto}/imagen', [AdminProductoController::class, 'guardarImagen'])->name('productos.imagen.store');
    Route::post('productos/{producto}/modelo-3d', [AdminProductoController::class, 'guardarModelo3D'])->name('productos.modelo3d.store');
    Route::delete('productos/{producto}/modelo-3d', [AdminProductoController::class, 'retirarModelo3D'])->name('productos.modelo3d.destroy');

        // Administración de compras
    Route::get('compras', [CompraController::class, 'index'])->name('compras.index');
    Route::get('compras/listado', [CompraController::class, 'listado'])->name('compras.listado');
    Route::get('compras/catalogos', [CompraController::class, 'catalogos'])->name('compras.catalogos');
    Route::get('compras/mercancia/{proveedor}', [CompraController::class, 'mercancia'])->name('compras.mercancia');
    Route::get('compras/comparar/{producto}', [CompraController::class, 'comparar'])->name('compras.comparar');

    Route::get('compras/cuentas-bancarias', [CompraController::class, 'cuentasBancarias'])->name('compras.cuentas-bancarias');
    Route::post('compras/{compra}/generar-transferencia', [CompraController::class, 'generarTransferencia'])->name('compras.generar-transferencia');
    Route::post('compras/{compra}/pagar', [CompraController::class, 'pagar'])->name('compras.pagar');
    Route::post('compras/{compra}/recibir', [CompraController::class, 'recibir'])->name('compras.recibir');
    Route::get('compras/{compra}/comprobante', [CompraController::class, 'comprobante'])->name('compras.comprobante');
    Route::get('tesoreria/referencias', [\App\Http\Controllers\Admin\TesoreriaController::class, 'referencias'])->name('tesoreria.referencias');


    Route::get('compras/{compra}', [CompraController::class, 'show'])->name('compras.show');
    Route::post('compras', [CompraController::class, 'store'])->name('compras.store');
    Route::put('compras/{compra}', [CompraController::class, 'update'])->name('compras.update');
    Route::patch('compras/{compra}/anular', [CompraController::class, 'anular'])->name('compras.anular');

    // Administración de inventario
    Route::get('inventarios', [InventarioController::class, 'index'])->name('inventarios.index');
    Route::get('inventarios/listado', [InventarioController::class, 'listado'])->name('inventarios.listado');
    Route::get('inventarios/movimientos', [InventarioController::class, 'movimientos'])->name('inventarios.movimientos');
    Route::get('inventarios/{variante}', [InventarioController::class, 'show'])->name('inventarios.show');
    Route::post('inventarios/{variante}/ajustar', [InventarioController::class, 'ajustar'])->name('inventarios.ajustar');
    Route::post('inventarios/{variante}/salida', [InventarioController::class, 'salida'])->name('inventarios.salida');
    Route::post('inventarios/{variante}/trasladar', [InventarioController::class, 'trasladar'])->name('inventarios.trasladar');


});

// Panel de Operador
Route::view('/operador/dashboard', 'operador.dashboard')
    ->middleware(['auth', 'rol:Operador'])
    ->name('operador.dashboard');


//pedidos y facturacion
Route::middleware(['auth', 'rol:Cliente,Administrador,Operador'])->group(function () {
    Route::get('/pedidos', [\App\Http\Controllers\PedidoController::class, 'index'])->name('pedidos.index');
    Route::get('/factura-sar/{id?}', [FacturaController::class, 'show'])->name('factura.sar');
});

Route::middleware(['auth', 'rol:Administrador,Operador'])->group(function () {
    Route::patch('/pedidos/{pedido}/estado', [\App\Http\Controllers\PedidoController::class, 'actualizarEstado'])->name('pedidos.estado');
});


// API de Ubicaciones
Route::prefix('api/ubicacion')->name('api.ubicacion.')->group(function () {
    Route::get('/reverse', [UbicacionApiController::class, 'reverse'])->name('reverse');
    Route::get('/catalogo', [UbicacionApiController::class, 'catalogo'])->name('catalogo');
    Route::get('/direcciones', [UbicacionApiController::class, 'misDirecciones'])->name('direcciones.index');
    Route::post('/direcciones', [UbicacionApiController::class, 'guardarDireccion'])->name('direcciones.store');
});