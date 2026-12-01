<?php

use App\Livewire\Admin\ConfiguracionNegocio;
use App\Livewire\Admin\ReglasReserva;
use App\Models\Negocio;
use App\Models\User;
use Livewire\Livewire;

// Sprint 3, HU1: el admin elige las reglas de reserva de una lista de opciones.

test('el admin ve la sección de reglas en "Mi negocio"', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/negocio')
        ->assertOk()
        ->assertSee('Reglas de reserva')
        ->assertSeeLivewire(ReglasReserva::class);
});

test('profesional y cliente no pueden cambiar las reglas', function (string $rol) {
    $usuario = $rol === 'profesional'
        ? User::factory()->profesional()->create()
        : User::factory()->create();

    $this->actingAs($usuario)->get('/admin/negocio')->assertForbidden();
})->with(['profesional', 'cliente']);

test('un negocio nuevo trae los valores recomendados', function () {
    $negocio = Negocio::actual();

    expect($negocio->intervalo_minutos)->toBe(15)
        ->and($negocio->anticipacion_minima_horas)->toBe(2)
        ->and($negocio->dias_maximos)->toBe(30)
        ->and($negocio->cliente_puede_cancelar)->toBeTrue()
        ->and($negocio->horas_para_cancelar)->toBe(24)
        ->and($negocio->eleccion_profesional)->toBe(Negocio::ELEGIR_O_CUALQUIERA)
        ->and($negocio->confirmacion)->toBe(Negocio::CONFIRMACION_AUTOMATICA)
        ->and($negocio->turnos_futuros_maximo)->toBe(3)
        ->and($negocio->confirmacionManual())->toBeFalse()
        ->and($negocio->tieneTopeDeTurnos())->toBeTrue();
});

test('la base de datos guarda los mismos valores por defecto que el modelo', function () {
    Negocio::query()->insert(['nombre' => 'Lola', 'created_at' => now(), 'updated_at' => now()]);

    $guardado = Negocio::query()->first();

    expect($guardado->only(Negocio::REGLAS))->toEqual((new Negocio)->only(Negocio::REGLAS));
});

test('el formulario arranca con las reglas guardadas', function () {
    Negocio::create(['nombre' => 'Lola', 'intervalo_minutos' => 30, 'confirmacion' => Negocio::CONFIRMACION_MANUAL]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ReglasReserva::class)
        ->assertSet('intervalo_minutos', 30)
        ->assertSet('confirmacion', Negocio::CONFIRMACION_MANUAL)
        ->assertSet('dias_maximos', 30);
});

test('el admin cambia todas las reglas', function () {
    Negocio::create(['nombre' => 'Lola']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ReglasReserva::class)
        ->set('intervalo_minutos', 30)
        ->set('anticipacion_minima_horas', 0)
        ->set('dias_maximos', 90)
        ->set('cliente_puede_cancelar', false)
        ->set('horas_para_cancelar', 48)
        ->set('eleccion_profesional', Negocio::SOLO_CUALQUIERA)
        ->set('confirmacion', Negocio::CONFIRMACION_MANUAL)
        ->set('turnos_futuros_maximo', 0)
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('reglas-guardadas');

    $negocio = Negocio::query()->first();

    expect($negocio->nombre)->toBe('Lola')
        ->and($negocio->intervalo_minutos)->toBe(30)
        ->and($negocio->anticipacion_minima_horas)->toBe(0)
        ->and($negocio->dias_maximos)->toBe(90)
        ->and($negocio->cliente_puede_cancelar)->toBeFalse()
        ->and($negocio->horas_para_cancelar)->toBe(48)
        ->and($negocio->eleccion_profesional)->toBe(Negocio::SOLO_CUALQUIERA)
        ->and($negocio->confirmacionManual())->toBeTrue()
        ->and($negocio->tieneTopeDeTurnos())->toBeFalse();
});

test('guardar las reglas sin datos del negocio crea la fila con el nombre de la app', function () {
    config(['app.name' => 'Turnero']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ReglasReserva::class)
        ->set('intervalo_minutos', 10)
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Negocio::count())->toBe(1)
        ->and(Negocio::query()->first()->nombre)->toBe('Turnero')
        ->and(Negocio::query()->first()->intervalo_minutos)->toBe(10);
});

test('solo acepta valores de la lista de opciones', function (string $campo, mixed $valor) {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ReglasReserva::class)
        ->set($campo, $valor)
        ->call('guardar')
        ->assertHasErrors([$campo => 'in']);

    expect(Negocio::count())->toBe(0);
})->with([
    'intervalo de 7 min' => ['intervalo_minutos', 7],
    'anticipación de 3 h' => ['anticipacion_minima_horas', 3],
    'reservar hasta 365 días' => ['dias_maximos', 365],
    'cancelar hasta 5 h antes' => ['horas_para_cancelar', 5],
    'elección inventada' => ['eleccion_profesional', 'al_azar'],
    'confirmación inventada' => ['confirmacion', 'por_email'],
    'tope de 4 turnos' => ['turnos_futuros_maximo', 4],
]);

test('si el cliente no puede cancelar, se oculta el plazo de cancelación', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ReglasReserva::class)
        ->assertSee('Hasta cuántas horas antes')
        ->set('cliente_puede_cancelar', false)
        ->assertDontSee('Hasta cuántas horas antes')
        ->assertSee('Solo el negocio cancela');
});

test('guardar los datos del negocio no pisa las reglas', function () {
    Negocio::create(['nombre' => 'Lola', 'intervalo_minutos' => 60]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ConfiguracionNegocio::class)
        ->set('nombre', 'Lola Peluquería')
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Negocio::query()->first()->intervalo_minutos)->toBe(60);
});
