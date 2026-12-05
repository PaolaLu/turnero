<?php

use App\Models\Bloqueo;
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

    // Sprint 5: Navidad, Año Nuevo y una tarde de inventario (jueves 10/12, a 3 días de hoy).
    expect(Bloqueo::delNegocio()->ordenados()->get()->map->cuandoTexto()->all())
        ->toBe(['Jueves 10/12 de 16:00 a 20:00', 'Viernes 25/12', 'Viernes 1/1']);

    // Sprint 5: Beto tiene una capacitación el lunes 14/12 (a 5 días de hoy, de lunes a viernes).
    expect(Bloqueo::ausencias()->sole()->cuandoTexto())->toBe('Lunes 14/12')
        ->and(Bloqueo::ausencias()->sole()->profesional->nombre())->toBe('Beto Ejemplo');

    // Ningún turno de ejemplo cae en un cierre.
    foreach (Turno::all() as $turno) {
        expect(Bloqueo::all()->contains(fn ($b) => $b->seSuperponeCon($turno->inicio, $turno->fin)))->toBeFalse();
    }

    // Se puede correr de nuevo sin duplicar nada.
    $this->seed(DatosDeEjemploSeeder::class);

    expect(Servicio::count())->toBe(2)->and(Profesional::count())->toBe(2)->and(Turno::count())->toBe(3)->and(Bloqueo::count())->toBe(4);
});

test('en producción no carga nada', function () {
    app()->detectEnvironment(fn () => 'production');

    // Se llama directo: "db:seed" en producción pide confirmación por consola.
    (new DatosDeEjemploSeeder)->run();

    expect(User::count())->toBe(0);
});
