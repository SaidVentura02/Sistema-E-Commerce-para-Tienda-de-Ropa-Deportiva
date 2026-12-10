<?php

use App\Http\Controllers\ApartadoController;
use App\Http\Controllers\GaleriaPublicaController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\MisFacturasController;
use App\Http\Controllers\Admin\GaleriaController;
use App\Http\Controllers\Admin\HistorialFiscalController;
use App\Http\Controllers\Admin\MatrizInventarioController;
use Illuminate\Support\Facades\Route;

Route::get('/galeria/foto/{foto}', [GaleriaPublicaController::class, 'show'])->whereNumber('foto')->name('galeria.foto');

Route::get('/factura-sar/{id}/pdf', [FacturaController::class, 'descargarPdf'])
    ->whereNumber('id')->middleware(['auth','rol:Cliente,Administrador,Operador,Vendedor','throttle:20,1'])->name('factura.pdf');

Route::middleware(['auth','rol:Cliente'])->group(function () {
    Route::get('/mis-facturas', [MisFacturasController::class, 'index'])->name('facturas.cliente.index');
    Route::get('/apartados', [ApartadoController::class,'index'])->name('apartados.index');
    Route::post('/apartados', [ApartadoController::class,'store'])->middleware('throttle:30,1')->name('apartados.store');
    Route::post('/apartados/carrito/{variante}', [ApartadoController::class,'desdeCarrito'])->whereNumber('variante')->name('apartados.carrito');
    Route::post('/apartados/{apartado}/comprar', [ApartadoController::class,'comprar'])->whereNumber('apartado')->name('apartados.comprar');
    Route::delete('/apartados/{apartado}', [ApartadoController::class,'cancelar'])->whereNumber('apartado')->name('apartados.cancelar');
});
Route::prefix('admin')->name('admin.')->middleware(['auth','rol:Administrador,Operador,Vendedor,Bodeguero'])->group(function () {
    Route::get('/matriz-inventario',[MatrizInventarioController::class,'index'])->name('inventarios.matriz');
});
Route::prefix('admin')->name('admin.')->middleware(['auth','rol:Administrador,Operador,Bodeguero'])->group(function () {
    Route::post('/matriz-inventario/{variante}',[MatrizInventarioController::class,'ajustar'])->name('inventarios.matriz.ajustar');
});
Route::prefix('admin')->name('admin.')->middleware(['auth','rol:Administrador,Operador,Vendedor'])->group(function () {
    Route::get('/historial-fiscal',[HistorialFiscalController::class,'index'])->name('facturas.historial');
});
Route::prefix('admin')->name('admin.')->middleware(['auth','rol:Administrador'])->group(function () {
    Route::get('/galeria-temporada',[GaleriaController::class,'index'])->name('galeria.index');
    Route::post('/galeria-temporada/{producto}/fotos',[GaleriaController::class,'store'])->middleware('throttle:15,1')->name('galeria.store');
    Route::patch('/galeria-temporada/{producto}/temporada',[GaleriaController::class,'temporada'])->name('galeria.temporada');
    Route::delete('/galeria-temporada/{producto}/fotos/{foto}',[GaleriaController::class,'retirar'])->whereNumber('foto')->name('galeria.retirar');
});
