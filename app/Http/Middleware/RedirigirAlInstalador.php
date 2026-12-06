<?php

namespace App\Http\Middleware;

use App\Services\Instalador;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sprint 6, HU2: mientras el sistema no está instalado, cualquier página lleva a /instalar.
 * Una vez instalado no hace nada (y /instalar deja de existir).
 */
class RedirigirAlInstalador
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('instalar', 'instalar/*') && ! Instalador::estaInstalado()) {
            return redirect()->route('instalar');
        }

        return $next($request);
    }
}
