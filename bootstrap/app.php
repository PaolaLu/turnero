<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RedirigirAlInstalador;
use App\Support\ArchivoEnv;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Sprint 6, HU2: en un servidor recién subido no hay .env. Se crea desde
// .env.produccion.example con una clave nueva, para que abra el instalador web (/instalar).
ArchivoEnv::crearSiFalta(dirname(__DIR__));

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias para proteger rutas por rol, ej: ->middleware('role:admin')
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Mientras el sistema no está instalado, todas las páginas llevan a /instalar.
        $middleware->web(append: [RedirigirAlInstalador::class]);

        // Sprint 8, HU5: los avisos de Mercado Pago llegan de afuera, sin token CSRF.
        // Son seguros igual: el pago se consulta siempre a Mercado Pago (ver AvisoMercadoPagoController).
        $middleware->validateCsrfTokens(except: ['mercadopago/avisos']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
