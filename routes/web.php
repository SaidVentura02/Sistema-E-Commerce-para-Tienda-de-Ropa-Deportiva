<?php

use App\Http\Controllers\ProductoController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\DisciplinaController;
use App\Http\Controllers\Admin\MarcaController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('inicio');
//para productos
Route::get('/productos/{id}', [ProductoController::class, 'show'])->name('productos.show');
Route::get('/productos/{id}/stock', [ProductoController::class, 'consultarStock'])->name('productos.stock');

Route::view('/admin/dashboard', 'admin.dashboard')
    ->name('admin.dashboard');

// Catálogos maestros (Said agregará aquí el middleware de roles: ->middleware('rol:Admin'))
Route::prefix('admin')->name('admin.')->group(function () {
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
});

Route::view('/carrito', 'tienda.carrito')
    ->name('carrito.demo');

Route::view('/checkout', 'tienda.checkout')
    ->name('checkout.demo');

Route::view('/home-3d-demo', 'tienda.home-3d-demo')
    ->name('home.3d.demo');

Route::view('/home', 'tienda.home')
    ->name('home');

Route::get('/factura-sar/{id?}', [FacturaController::class, 'show'])
    ->name('factura.sar');