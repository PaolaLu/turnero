<?php

use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\TurnoActualizado;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 8, HU5: cuándo corresponde devolver la seña y cómo se anota.
// Sprint 9, paso 1: sin Mercado Pago, el negocio devuelve la plata por fuera y toca "Ya la devolví".
// "Ahora" es el lunes 7/12/2026 a las 08:00. Seña del 30 % de $ 8.000 = $ 2.400.

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create([
        'nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60, 'dias_maximos' => 14,
        'horas_para_cancelar' => 24, 'sena_tipo' => Negocio::SENA_PORCENTAJE, 'sena_porcentaje' => 30,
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

/** Turno reservado con una seña de $ 2.400 todavía sin pagar. */
function turnoConSena(string $inicio = '2026-12-09 09:00'): Turno
{
    $turno = app(ReservaDeTurnos::class)->reservar(
        User::firstWhere('name', 'Carla'), Servicio::first(), Profesional::first(), CarbonImmutable::parse($inicio),
    );
    $turno->update(['sena_monto' => 2400]);

    return $turno->refresh();
}

function senaPagada(Turno $turno): Turno
{
    $turno->update(['estado' => Turno::CONFIRMADO, 'sena_pagada_at' => now()]);

    return $turno->refresh();
}

describe('cuándo corresponde devolver', function () {
    test('si cancela el negocio, siempre', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        expect($turno->fresh()->senaADevolver(Negocio::actual()))->toBeTrue();
    });

    test('si cancela el cliente a tiempo, según la regla', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_CLIENTE);

        expect($turno->fresh()->senaADevolver(Negocio::actual()))->toBeTrue();

        Negocio::query()->update(['sena_devolucion' => Negocio::DEVOLVER_NUNCA]);
        Once::flush();
        expect($turno->fresh()->senaADevolver(Negocio::actual()))->toBeFalse();
    });

    test('si cancela tarde, no vino o no pagó, no', function () {
        $tarde = senaPagada(turnoConSena('2026-12-07 11:00'));
        $tarde->update(['estado' => Turno::CANCELADO, 'cancelado_por' => Turno::CANCELADO_POR_CLIENTE, 'cancelado_at' => now()]);
        $ausente = senaPagada(turnoConSena('2026-12-08 09:00'));
        $ausente->update(['estado' => Turno::AUSENTE]);
        $sinPagar = turnoConSena('2026-12-08 10:00');
        $sinPagar->cancelar(Turno::CANCELADO_POR_CLIENTE);

        $negocio = Negocio::actual();
        expect($tarde->fresh()->senaADevolver($negocio))->toBeFalse()
            ->and($ausente->fresh()->senaADevolver($negocio))->toBeFalse()
            ->and($sinPagar->fresh()->senaADevolver($negocio))->toBeFalse();
    });

    test('el email de cancelación le dice al cliente si se la devuelven', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        $mail = (new TurnoActualizado($turno->fresh(), TurnoActualizado::CANCELADO_POR_NEGOCIO))->toMail($this->cliente);
        expect(implode(' ', $mail->introLines))->toContain('Te vamos a devolver la seña de $ 2.400');
    });
});

describe('devolver la seña', function () {
    test('el admin anota "Ya la devolví" desde la Agenda y el cliente recibe un email', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSee('Señas para devolver (1)')
            ->assertSee('Ya la devolví')
            ->assertDontSee('Mercado Pago')
            ->call('devolverSena', $turno->id)
            ->assertSee('anotamos que le devolviste a Carla la seña de $ 2.400')
            ->assertDontSee('Señas para devolver');

        expect($turno->fresh()->senaDevuelta())->toBeTrue();
        Notification::assertSentTo($this->cliente, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::SENA_DEVUELTA);
    });

    test('el email de devolución no menciona Mercado Pago', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        $turno->marcarSenaDevuelta();

        $mail = (new TurnoActualizado($turno->fresh(), TurnoActualizado::SENA_DEVUELTA))->toMail($this->cliente);
        expect(implode(' ', $mail->introLines))->toContain('Te devolvimos la seña de $ 2.400')->not->toContain('Mercado Pago');
    });

    test('no se anota dos veces ni en turnos activos', function () {
        $turno = senaPagada(turnoConSena());

        expect($turno->marcarSenaDevuelta())->toBeFalse();

        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        expect($turno->fresh()->marcarSenaDevuelta())->toBeTrue()
            ->and($turno->fresh()->marcarSenaDevuelta())->toBeFalse();
        expect(Notification::sent($this->cliente, TurnoActualizado::class)
            ->filter(fn ($n) => $n->tipo === TurnoActualizado::SENA_DEVUELTA))->toHaveCount(1);
    });

    test('el profesional no puede anotarla', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        Livewire::actingAs($this->ana->user)->test(Agenda::class)->call('devolverSena', $turno->id);

        expect($turno->fresh()->senaDevuelta())->toBeFalse();
    });

    test('el inicio del admin avisa las señas para devolver', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Hay 1 seña para devolver');
        $this->actingAs($this->ana->user)->get('/dashboard')->assertDontSee('para devolver');
    });

    test('el cliente ve en Mis turnos que se la van a devolver y después que se devolvió', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        Livewire::actingAs($this->cliente)->test(MisTurnos::class)
            ->assertSee('El negocio te va a devolver la seña de $ 2.400');

        $turno->update(['sena_devuelta_at' => now()]);

        Livewire::actingAs($this->cliente)->test(MisTurnos::class)
            ->assertSee('Te devolvimos la seña de $ 2.400');
    });
});
