<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FacturaController;

Route::get('/', function () {
    return view('tienda.home');
})->name('home');

Route::view('/admin/dashboard', 'admin.dashboard')
    ->name('admin.dashboard');

Route::view('/carrito', 'tienda.carrito')
    ->name('carrito.demo');

Route::view('/checkout', 'tienda.checkout')
    ->name('checkout.demo');

Route::view('/home-3d-demo', 'tienda.home-3d-demo')
    ->name('home.3d.demo');

Route::redirect('/home', '/');

Route::get('/factura-sar/{id?}', [FacturaController::class, 'show'])
    ->name('factura.sar');