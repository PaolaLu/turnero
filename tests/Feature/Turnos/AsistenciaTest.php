<?php

use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// Sprint 8, HU1: marcar "Atendido" o "No vino" y el contador de faltas.
// "Ahora" es el lunes 7/12/2026 a las 10:15.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 10:15'));
    Negocio::create(['nombre' => 'Lola']);

    $this->admin = User::factory()->admin()->create();
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->beto = Profesional::factory()->create();
    $this->beto->user->update(['name' => 'Beto']);
    Servicio::factory()->create(['nombre' => 'Corte']);
    $this->carla = User::factory()->create(['name' => 'Carla', 'email' => 'carla@test.com']);
});

function turnoAsistencia(Profesional $profesional, string $inicio, array $datos = []): Turno
{
    return Turno::factory()->for($profesional)->for(Servicio::first())
        ->for(User::firstWhere('email', 'carla@test.com'), 'cliente')
        ->el($inicio)->create($datos);
}

describe('botones', function () {
    test('aparecen recién cuando el turno empezó', function () {
        turnoAsistencia($this->ana, '2026-12-07 10:00'); // empezó
        turnoAsistencia($this->ana, '2026-12-07 11:00'); // todavía no

        $html = Livewire::actingAs($this->admin)->test(Agenda::class)->html();

        // Un solo par de botones: el del turno de las 10.
        expect(substr_count($html, 'marcarAtendido('))->toBe(1)
            ->and(substr_count($html, 'marcarNoVino('))->toBe(1);
    });

    test('no aparecen en un turno cancelado', function () {
        turnoAsistencia($this->ana, '2026-12-07 10:00', ['estado' => Turno::CANCELADO, 'cancelado_por' => Turno::CANCELADO_POR_CLIENTE]);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertDontSee('marcarAtendido(', false);
    });

    test('el profesional los ve en sus turnos, no en los de otro', function () {
        turnoAsistencia($this->ana, '2026-12-07 10:00');

        Livewire::actingAs($this->ana->user)->test(Agenda::class)
            ->assertSee('marcarAtendido(', false);

        // Beto no ve el turno de Ana (ya pasaba desde el Sprint 3).
        Livewire::actingAs($this->beto->user)->test(Agenda::class)
            ->assertDontSee('marcarAtendido(', false);
    });
});

describe('marcar', function () {
    test('el admin marca Atendido: guarda quién y cuándo, sin mandar emails', function () {
        Notification::fake();
        $turno = turnoAsistencia($this->ana, '2026-12-07 10:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('marcarAtendido', $turno->id)
            ->assertSee('Carla quedó como atendido')
            ->assertSee('Atendido');

        $turno->refresh();
        expect($turno->estado)->toBe(Turno::COMPLETADO)
            ->and($turno->marcado_por)->toBe($this->admin->id)
            ->and($turno->marcado_at->toDateTimeString())->toBe('2026-12-07 10:15:00');
        Notification::assertNothingSent();
    });

    test('el profesional marca No vino en un turno suyo', function () {
        $turno = turnoAsistencia($this->ana, '2026-12-07 10:00');

        Livewire::actingAs($this->ana->user)->test(Agenda::class)
            ->call('marcarNoVino', $turno->id)
            ->assertSee('Carla quedó como que no vino')
            ->assertSee('No vino');

        expect($turno->fresh()->estado)->toBe(Turno::AUSENTE);
    });

    test('el profesional no puede marcar un turno de otro aunque mande la acción', function () {
        $turno = turnoAsistencia($this->beto, '2026-12-07 10:00');

        Livewire::actingAs($this->ana->user)->test(Agenda::class)
            ->call('marcarNoVino', $turno->id);

        expect($turno->fresh()->estado)->toBe(Turno::CONFIRMADO);
    });

    test('no se marca un turno que todavía no empezó', function () {
        $turno = turnoAsistencia($this->ana, '2026-12-07 11:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('marcarAtendido', $turno->id);

        expect($turno->fresh()->estado)->toBe(Turno::CONFIRMADO);
    });

    test('un turno pendiente que ya empezó también se puede marcar', function () {
        $turno = turnoAsistencia($this->ana, '2026-12-07 10:00', ['estado' => Turno::PENDIENTE]);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('marcarAtendido', $turno->id);

        expect($turno->fresh()->estado)->toBe(Turno::COMPLETADO);
    });

    test('un turno de un día anterior sin marcar se puede marcar', function () {
        $turno = turnoAsistencia($this->ana, '2026-12-03 16:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-03')
            ->assertSee('marcarAtendido(', false)
            ->call('marcarNoVino', $turno->id);

        expect($turno->fresh()->estado)->toBe(Turno::AUSENTE);
    });

    test('se corrige el mismo día, pero no al día siguiente', function () {
        $turno = turnoAsistencia($this->ana, '2026-12-07 10:00');
        $agenda = Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('marcarNoVino', $turno->id)
            ->assertSee('Podés corregirlo hasta hoy a la noche')
            ->call('marcarAtendido', $turno->id);

        expect($turno->fresh()->estado)->toBe(Turno::COMPLETADO);

        $this->travelTo(CarbonImmutable::parse('2026-12-08 09:00'));

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-07')
            ->assertDontSee('marcarNoVino(', false)
            ->call('marcarNoVino', $turno->id);

        expect($turno->fresh()->estado)->toBe(Turno::COMPLETADO);
    });

    test('un turno cancelado no se marca, y uno marcado no se cancela', function () {
        $cancelado = turnoAsistencia($this->ana, '2026-12-07 10:00', ['estado' => Turno::CANCELADO, 'cancelado_por' => Turno::CANCELADO_POR_NEGOCIO]);
        $atendido = turnoAsistencia($this->beto, '2026-12-07 10:00', ['estado' => Turno::COMPLETADO, 'marcado_at' => now()]);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('marcarAtendido', $cancelado->id)
            ->call('cancelar', $atendido->id);

        expect($cancelado->fresh()->estado)->toBe(Turno::CANCELADO)
            ->and($atendido->fresh()->estado)->toBe(Turno::COMPLETADO);
    });

    test('un turno marcado deja de ocupar horario y no se puede reprogramar', function () {
        $turno = turnoAsistencia($this->ana, '2026-12-07 10:00', ['estado' => Turno::AUSENTE, 'marcado_at' => now()]);

        expect(Turno::activos()->count())->toBe(0)
            ->and($turno->sePuedeReprogramar())->toBeFalse();
    });

    test('marcarAsistencia solo acepta completado o ausente', function () {
        $turno = turnoAsistencia($this->ana, '2026-12-07 10:00');

        $turno->marcarAsistencia(Turno::CANCELADO, $this->admin);
    })->throws(InvalidArgumentException::class);
});

describe('faltas', function () {
    test('la Agenda muestra cuántas veces faltó el cliente', function () {
        turnoAsistencia($this->ana, '2026-11-20 10:00', ['estado' => Turno::AUSENTE]);
        turnoAsistencia($this->beto, '2026-11-27 10:00', ['estado' => Turno::AUSENTE]);
        turnoAsistencia($this->ana, '2026-11-30 10:00', ['estado' => Turno::COMPLETADO]);
        turnoAsistencia($this->ana, '2026-12-07 12:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSee('Faltó 2 veces');
    });

    test('dice "vez" cuando faltó una sola vez, y nada si nunca faltó', function () {
        turnoAsistencia($this->ana, '2026-12-07 12:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertDontSee('Faltó');

        turnoAsistencia($this->ana, '2026-11-20 10:00', ['estado' => Turno::AUSENTE]);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSee('Faltó 1 vez');
    });

    test('faltasPorCliente cuenta solo los ausentes de cada cliente', function () {
        $otro = User::factory()->create();
        turnoAsistencia($this->ana, '2026-11-20 10:00', ['estado' => Turno::AUSENTE]);
        turnoAsistencia($this->ana, '2026-11-21 10:00', ['estado' => Turno::CANCELADO]);
        Turno::factory()->for($this->ana)->for(Servicio::first())->for($otro, 'cliente')
            ->el('2026-11-22 10:00')->create(['estado' => Turno::COMPLETADO]);

        expect(Turno::faltasPorCliente([$this->carla->id, $otro->id]))->toBe([$this->carla->id => 1])
            ->and(Turno::faltasPorCliente([]))->toBe([]);
    });

    test('la vista Columnas marca los que no vinieron', function () {
        turnoAsistencia($this->ana, '2026-12-07 10:00', ['estado' => Turno::AUSENTE]);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('cambiarVista', Agenda::COLUMNAS)
            ->assertSee('· No vino');
    });
});

describe('Mis turnos', function () {
    test('el cliente ve cómo terminaron sus turnos anteriores', function () {
        turnoAsistencia($this->ana, '2026-12-01 10:00', ['estado' => Turno::COMPLETADO]);
        turnoAsistencia($this->ana, '2026-12-02 10:00', ['estado' => Turno::AUSENTE]);
        turnoAsistencia($this->ana, '2026-12-03 10:00'); // nadie lo marcó

        Livewire::actingAs($this->carla)->test(MisTurnos::class)
            ->assertSeeInOrder(['Jueves 3/12', 'Pasado', 'Miércoles 2/12', 'No asististe', 'Martes 1/12', 'Atendido']);
    });

    test('un turno marcado mientras sucede pasa a Anteriores', function () {
        turnoAsistencia($this->ana, '2026-12-07 10:00', ['estado' => Turno::COMPLETADO]);

        Livewire::actingAs($this->carla)->test(MisTurnos::class)
            ->assertSee('No tenés turnos próximos')
            ->assertSeeInOrder(['Anteriores y cancelados', 'Lunes 7/12', 'Atendido']);
    });
});

describe('inicio', function () {
    test('el admin ve los turnos sin marcar de días anteriores, con link al primero', function () {
        turnoAsistencia($this->ana, '2026-12-03 16:00');
        turnoAsistencia($this->beto, '2026-12-04 16:00');
        turnoAsistencia($this->ana, '2026-12-05 16:00', ['estado' => Turno::COMPLETADO]);
        turnoAsistencia($this->ana, '2026-12-07 09:00'); // de hoy: todavía no cuenta

        $this->actingAs($this->admin)->get('/dashboard')
            ->assertSee('Hay 2 turnos sin marcar')
            ->assertSee('dia=2026-12-03', false);
    });

    test('el profesional ve solo los suyos', function () {
        turnoAsistencia($this->ana, '2026-12-03 16:00');
        turnoAsistencia($this->beto, '2026-12-04 16:00');

        $this->actingAs($this->beto->user)->get('/dashboard')
            ->assertSee('Hay 1 turno sin marcar')
            ->assertSee('dia=2026-12-04', false);
    });

    test('sin turnos pendientes de marcar no aparece el aviso, y el cliente nunca lo ve', function () {
        turnoAsistencia($this->ana, '2026-12-03 16:00', ['estado' => Turno::AUSENTE]);

        $this->actingAs($this->admin)->get('/dashboard')->assertDontSee('sin marcar');

        turnoAsistencia($this->ana, '2026-12-04 16:00');
        $this->actingAs($this->carla)->get('/dashboard')->assertDontSee('sin marcar');
    });
});
