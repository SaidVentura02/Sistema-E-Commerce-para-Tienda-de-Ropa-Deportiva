<?php

namespace App\Providers;

use App\Models\Disciplina;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(\App\Services\SucursalService::class);
        $this->app->scoped(\App\Services\CarritoService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.tienda', function ($vista) {
            $disciplinas = \Illuminate\Support\Facades\Cache::remember(
                'sportcenter:menu:disciplinas:v2',
                60,
                fn () => Disciplina::orderBy('nombre')
                    ->pluck('nombre')
                    ->all()
            );

            $vista->with('disciplinasMenu', $disciplinas);
        });
    }
}
