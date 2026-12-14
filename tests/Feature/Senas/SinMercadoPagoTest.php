<?php

use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Livewire\ReservarTurno;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\TurnoActualizado;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

// Sprint 9, paso 1 (HU1): se quitó Mercado Pago. La reserva, la asistencia y la lista de espera
// siguen igual; la seña queda apagada hasta que el negocio cargue sus datos para transferir.

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create([
        'nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60, 'dias_maximos' => 14,
        'sena_tipo' => Negocio::SENA_PORCENTAJE, 'sena_porcentaje' => 30,
    ]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '12:00']);
    }

    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60, 'precio' => 8000]);
    $this->ana = Profesional::factory()->create();
    $this->ana->servicios()->attach($this->corte);
    $this->admin = User::factory()->admin()->create();
    $this->cliente = User::factory()->create(['name' => 'Carla']);
});

test('no quedan rutas, comandos ni tareas programadas de Mercado Pago', function () {
    foreach (['mercadopago.avisos', 'sena.pagar', 'sena.volver', 'sena.simulador', 'sena.simular'] as $ruta) {
        expect(Route::has($ruta))->toBeFalse();
    }
    $this->post('/mercadopago/avisos')->assertNotFound();

    expect(Artisan::all())->not->toHaveKey('turnero:senas')
        ->and(collect(app(Schedule::class)->events())->map->command->implode(' '))->not->toContain('turnero:senas')
        ->and(config('turnero'))->not->toHaveKey('mp_simulado');
});

test('la base ya no tiene columnas de Mercado Pago, pero conserva las de la seña', function () {
    expect(Schema::hasColumns('negocio', ['mp_access_token', 'mp_cuenta', 'mp_webhook_secret']))->toBeFalse()
        ->and(Schema::hasColumns('turnos', ['mp_preferencia_id', 'mp_pago_id', 'mp_devolucion_id']))->toBeFalse()
        ->and(Schema::hasColumns('negocio', ['sena_tipo', 'sena_porcentaje', 'sena_monto', 'sena_devolucion']))->toBeTrue()
        ->and(Schema::hasColumns('turnos', ['sena_monto', 'sena_pagada_at', 'sena_devuelta_at']))->toBeTrue();
});

test('con la regla de seña pero sin datos para transferir, se reserva sin seña y salen los emails de siempre', function () {
    $turno = app(ReservaDeTurnos::class)->reservar($this->cliente, $this->corte, $this->ana, CarbonImmutable::parse('2026-12-08 09:00'));

    expect(Negocio::actual()->cobraSena())->toBeFalse()
        ->and($turno->estado)->toBe(Turno::CONFIRMADO)
        ->and($turno->sena_monto)->toBeNull();
    Notification::assertSentTo($this->cliente, TurnoActualizado::class);
});

test('la pantalla de reserva no ofrece pagar con Mercado Pago', function () {
    Livewire::actingAs($this->cliente)->test(ReservarTurno::class)
        ->set('servicioId', $this->corte->id)
        ->assertDontSee('Mercado Pago');
});

test('un turno que había quedado esperando la seña se ve sin links de pago', function () {
    $turno = Turno::factory()->create([
        'cliente_id' => $this->cliente->id, 'profesional_id' => $this->ana->id, 'servicio_id' => $this->corte->id,
        'inicio' => '2026-12-08 09:00', 'fin' => '2026-12-08 10:00', 'precio' => 8000,
        'estado' => Turno::ESPERANDO_PAGO, 'sena_monto' => 2400,
    ]);

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->assertSee('Falta la seña')
        ->assertSee('El negocio confirma el turno cuando la recibe')
        ->assertDontSee('Mercado Pago');

    Livewire::actingAs($this->admin)->test(Agenda::class)
        ->call('irA', '2026-12-08')
        ->assertSee('Esperando seña')
        ->assertSee('Seña de $ 2.400 sin registrar')
        ->call('cancelar', $turno->id);

    expect($turno->fresh()->estado)->toBe(Turno::CANCELADO);
});
