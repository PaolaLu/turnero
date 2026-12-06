<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sprint 6, HU2: antes de instalar, la base todavía no está configurada. Las sesiones
        // y la caché van a archivos para que el instalador web (/instalar) pueda abrir.
        // (TURNERO_INSTALADO se lee del .env; no se consulta la base acá.)
        if (! config('turnero.instalado')) {
            config(['session.driver' => 'file', 'cache.default' => 'file']);
        }
    }
}
