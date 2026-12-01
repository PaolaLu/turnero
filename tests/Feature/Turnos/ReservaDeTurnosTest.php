<?php

use App\Exceptions\ReservaRechazada;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Once;

// Sprint 3, HU2: reservar aplicando las reglas del negocio.
// "Ahora" es el lunes 7/12/2026 a las 08:00. El negocio atiende de lunes a viernes de 9 a 18.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 30]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '18:00']);
    }

    $this->servicio = Servicio::factory()->create(['duracion_minutos' => 45, 'precio' => 8000]);
    $this->ana = Profesional::factory()->create();
    $this->ana->servicios()->attach($this->servicio);
    $this->cliente = User::factory()->create();
    $this->reserva = new ReservaDeTurnos;
});

function a(string $hora): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-07 '.$hora);
}

/** Cambia una regla del negocio (Negocio::actual() se guarda por pedido, hay que olvidarlo). */
function regla(array $cambios): void
{
    Negocio::query()->update($cambios);
    Once::flush();
}

test('reserva un turno confirmado y guarda duración y precio del servicio', function () {
    $turno = $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a('10:00'));

    expect($turno->estado)->toBe(Turno::CONFIRMADO)
        ->and($turno->cliente_id)->toBe($this->cliente->id)
        ->and($turno->profesional_id)->toBe($this->ana->id)
        ->and($turno->inicio->format('Y-m-d H:i'))->toBe('2026-12-07 10:00')
        ->and($turno->fin->format('H:i'))->toBe('10:45')
        ->and($turno->duracion_minutos)->toBe(45)
        ->and($turno->precio)->toBe('8000.00');

    // Si después cambia el servicio, el turno no cambia.
    $this->servicio->update(['duracion_minutos' => 90, 'precio' => 9999]);
    expect($turno->fresh()->duracion_minutos)->toBe(45)->and($turno->fresh()->precio)->toBe('8000.00');
});

test('con confirmación manual el turno queda pendiente', function () {
    regla(['confirmacion' => Negocio::CONFIRMACION_MANUAL]);

    $turno = $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a('10:00'));

    expect($turno->estado)->toBe(Turno::PENDIENTE);
});

test('el mismo horario no se puede reservar dos veces', function () {
    $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a('10:00'));

    $this->reserva->reservar(User::factory()->create(), $this->servicio, $this->ana, a('10:30'));
})->throws(ReservaRechazada::class, 'Ese horario se acaba de ocupar');

test('no se puede reservar un horario fuera de la grilla o fuera del horario', function (string $hora) {
    $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a($hora));
})->throws(ReservaRechazada::class, 'Ese horario se acaba de ocupar')
    ->with(['10:10', '17:30', '07:00']);

test('respeta el tope de turnos futuros por cliente', function () {
    regla(['turnos_futuros_maximo' => 2]);

    $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a('09:00'));
    $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a('10:00'));

    expect(fn () => $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a('11:00')))
        ->toThrow(ReservaRechazada::class, 'Ya tenés 2 turnos reservados');
});

test('los turnos cancelados o pasados no cuentan para el tope, y 0 es sin límite', function () {
    regla(['turnos_futuros_maximo' => 1]);
    Turno::factory()->for($this->cliente, 'cliente')->el('2026-12-07 09:00')->cancelado()->create();
    Turno::factory()->for($this->cliente, 'cliente')->el('2026-12-01 09:00')->create();

    $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a('10:00'));

    regla(['turnos_futuros_maximo' => 0]);
    foreach (['11:00', '12:00', '13:00', '14:00'] as $hora) {
        $this->reserva->reservar($this->cliente, $this->servicio, $this->ana, a($hora));
    }

    expect($this->cliente->turnos()->activos()->futuros()->count())->toBe(5);
});

test('solo los clientes reservan', function () {
    $this->reserva->reservar(User::factory()->admin()->create(), $this->servicio, $this->ana, a('10:00'));
})->throws(ReservaRechazada::class, 'Solo los clientes');

test('no se reserva con un profesional que no hace el servicio', function () {
    $otro = Profesional::factory()->create();

    $this->reserva->reservar($this->cliente, $this->servicio, $otro, a('10:00'));
})->throws(ReservaRechazada::class, 'no está disponible');

describe('elección de profesional', function () {
    beforeEach(function () {
        $this->beto = Profesional::factory()->create();
        $this->beto->servicios()->attach($this->servicio);
    });

    test('con "Cualquiera" asigna al que tiene menos turnos ese día', function () {
        Turno::factory()->for($this->ana)->el('2026-12-07 15:00')->create();

        $turno = $this->reserva->reservar($this->cliente, $this->servicio, null, a('10:00'));

        expect($turno->profesional_id)->toBe($this->beto->id);
    });

    test('con "Cualquiera" y todos ocupados, rechaza', function () {
        Turno::factory()->for($this->ana)->el('2026-12-07 10:00', 60)->create();
        Turno::factory()->for($this->beto)->el('2026-12-07 10:00', 60)->create();

        $this->reserva->reservar($this->cliente, $this->servicio, null, a('10:00'));
    })->throws(ReservaRechazada::class, 'Ese horario se acaba de ocupar');

    test('si la regla es "siempre elige", sin profesional rechaza', function () {
        regla(['eleccion_profesional' => Negocio::SOLO_ELEGIR]);

        $this->reserva->reservar($this->cliente, $this->servicio, null, a('10:00'));
    })->throws(ReservaRechazada::class, 'Elegí con qué profesional');

    test('si la regla es "lo asigna el sistema", ignora el profesional elegido', function () {
        regla(['eleccion_profesional' => Negocio::SOLO_CUALQUIERA]);
        Turno::factory()->for($this->beto)->el('2026-12-07 15:00')->create();

        // Pide a Beto, pero el sistema reparte: Ana tiene menos turnos.
        $turno = $this->reserva->reservar($this->cliente, $this->servicio, $this->beto, a('10:00'));

        expect($turno->profesional_id)->toBe($this->ana->id);
    });
});
