<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Devuelve el manifest de la PWA.
 *
 * Es una ruta (y no un archivo estático en public/) para que el nombre y el
 * logo puedan salir de la configuración de cada negocio. Además así controlamos
 * el Content-Type, que algunos hostings compartidos no conocen para .webmanifest.
 */
class PwaManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $nombre = config('app.name');

        $manifest = [
            'name' => $nombre,
            'short_name' => mb_strimwidth($nombre, 0, 12, ''),
            'description' => 'Reservá tus turnos online.',
            'lang' => 'es',
            'start_url' => '/?origen=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => config('turnero.pwa.theme_color'),
            'background_color' => config('turnero.pwa.background_color'),
            'icons' => [
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('icons/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
