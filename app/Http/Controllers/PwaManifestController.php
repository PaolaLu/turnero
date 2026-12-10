<?php

namespace App\Http\Controllers;

use App\Models\Negocio;
use Illuminate\Http\JsonResponse;

/**
 * Devuelve el manifest de la PWA.
 *
 * Es una ruta (y no un archivo estático en public/) para que el nombre y la
 * descripción salgan de la configuración de cada negocio ("Mi negocio"). Además así controlamos
 * el Content-Type, que algunos hostings compartidos no conocen para .webmanifest.
 */
class PwaManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $negocio = Negocio::actual();
        $nombre = $negocio->nombre;

        $manifest = [
            'name' => $nombre,
            'short_name' => mb_strimwidth($nombre, 0, 12, ''),
            'description' => $negocio->descripcion ?: 'Reservá tus turnos online.',
            'lang' => 'es',
            'start_url' => '/?origen=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => $negocio->colorHex(), // Sprint 7, HU1: color de marca
            'background_color' => config('turnero.pwa.background_color'),
            // Rutas relativas: el navegador las resuelve contra el mismo dominio y
            // protocolo del manifest, así no hay problemas de http/https detrás de un proxy.
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
