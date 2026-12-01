<?php

namespace App\Providers;

use App\Models\Disciplina;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        View::composer('layouts.tienda', function ($vista) {
            $vista->with('disciplinasMenu', Disciplina::orderBy('nombre')->pluck('nombre'));
        });
    }
}