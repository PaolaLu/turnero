<?php

use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatosDeEjemploSeeder;

// Sprint 3, HU2: datos de ejemplo para probar en local.

test('carga servicios, profesionales, clientes y turnos sin superponer', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    $this->seed(DatosDeEjemploSeeder::class);

    expect(Servicio::count())->toBe(2)
        ->and(Profesional::count())->toBe(2)
        ->and(User::where('email', 'cliente@turnero.test')->first()->isCliente())->toBeTrue()
        ->and(Turno::count())->toBe(3);

    // Se puede correr de nuevo sin duplicar nada.
    $this->seed(DatosDeEjemploSeeder::class);

    expect(Servicio::count())->toBe(2)->and(Profesional::count())->toBe(2)->and(Turno::count())->toBe(3);
});

test('en producción no carga nada', function () {
    app()->detectEnvironment(fn () => 'production');

    // Se llama directo: "db:seed" en producción pide confirmación por consola.
    (new DatosDeEjemploSeeder)->run();

    expect(User::count())->toBe(0);
});
