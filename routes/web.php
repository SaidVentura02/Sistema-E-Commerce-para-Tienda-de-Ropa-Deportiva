<?php

use App\Http\Controllers\Admin\MarcaController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('inicio');

Route::view('/admin/dashboard', 'admin.dashboard')
    ->name('admin.dashboard');

// Catálogos maestros (Said agregará aquí el middleware de roles: ->middleware('rol:Admin'))
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('marcas', [MarcaController::class, 'index'])->name('marcas.index');
    Route::get('marcas/listado', [MarcaController::class, 'listado'])->name('marcas.listado');
    Route::post('marcas', [MarcaController::class, 'store'])->name('marcas.store');
    Route::put('marcas/{marca}', [MarcaController::class, 'update'])->name('marcas.update');
    Route::delete('marcas/{marca}', [MarcaController::class, 'destroy'])->name('marcas.destroy');
});

Route::view('/carrito', 'tienda.carrito')
    ->name('carrito.demo');

Route::view('/checkout', 'tienda.checkout')
    ->name('checkout.demo');

Route::view('/home-3d-demo', 'tienda.home-3d-demo')
    ->name('home.3d.demo');

Route::view('/home', 'tienda.home')
    ->name('home');