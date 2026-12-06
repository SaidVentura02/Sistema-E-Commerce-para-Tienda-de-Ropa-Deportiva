<?php

use App\Http\Controllers\Api\CatalogoApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->name('api.')->group(function () {
    Route::get('/marcas', [CatalogoApiController::class, 'marcas'])->name('marcas');
    Route::get('/categorias', [CatalogoApiController::class, 'categorias'])->name('categorias');
    Route::get('/disciplinas', [CatalogoApiController::class, 'disciplinas'])->name('disciplinas');
    Route::get('/productos', [CatalogoApiController::class, 'productos'])->name('productos');
});
