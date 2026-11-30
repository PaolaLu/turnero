<?php

use App\Models\User;

// HU4: layout responsive + app instalable (PWA).

test('el manifest tiene lo que Chrome pide para instalar la app', function () {
    $respuesta = $this->get('/manifest.webmanifest');

    $respuesta->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('name', config('app.name'))
        ->assertJsonPath('display', 'standalone')
        ->assertJsonPath('lang', 'es')
        ->assertJsonPath('scope', '/');

    $tamanios = collect($respuesta->json('icons'))->pluck('sizes');
    expect($tamanios)->toContain('192x192')->toContain('512x512')
        ->and(collect($respuesta->json('icons'))->pluck('purpose'))->toContain('maskable');
});

test('los íconos, el service worker y la página offline existen', function (string $archivo) {
    expect(file_exists(public_path($archivo)))->toBeTrue();
})->with([
    'icons/icon-192.png',
    'icons/icon-512.png',
    'icons/icon-maskable-512.png',
    'icons/apple-touch-icon.png',
    'sw.js',
    'offline.html',
]);

test('la página de inicio está en español y enlaza el manifest', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Reservá tu turno online')
        ->assertSee('rel="manifest"', false)
        ->assertSee('name="theme-color"', false)
        ->assertSee('name="viewport"', false);
});

test('las pantallas de login y del panel también enlazan el manifest', function () {
    $this->get('/login')->assertSee('rel="manifest"', false);

    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertSee('rel="manifest"', false);
});

test('la página de inicio muestra "Ir a mi cuenta" a quien ya ingresó', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertSee('Ir a mi cuenta')
        ->assertDontSee('Ya tengo cuenta');
});
