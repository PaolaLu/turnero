<?php

use App\Exceptions\ReservaRechazada;
use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Models\Bloqueo;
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
use Livewire\Livewire;

// Sprint 5, HU4: el negocio reprograma un turno desde la Agenda.
// "Ahora" es el lunes 7/12/2026 a las 08:00. El negocio atiende de lunes a viernes de 9 a 13.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Notification::fake();

    Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 30]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '13:00']);
    }

    $this->servicio = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60]);
    $this->ana = Profesional::factory()->for(User::factory()->profesional()->state(['name' => 'Ana']))->create();
    $this->beto = Profesional::factory()->for(User::factory()->profesional()->state(['name' => 'Beto']))->create();
    $this->ana->servicios()->attach($this->servicio);
    $this->beto->servicios()->attach($this->servicio);

    $this->carla = User::factory()->create(['name' => 'Carla']);
    $this->turno = Turno::factory()->for($this->ana)->for($this->servicio)->for($this->carla, 'cliente')
        ->el('2026-12-08 10:00', 60)->create(['recordatorio_enviado_at' => now()]);
    $this->admin = User::factory()->admin()->create();
});

function reprogramar(Turno $turno, Profesional $profesional, string $inicio, string $por = Turno::CANCELADO_POR_NEGOCIO): Turno
{
    return app(ReservaDeTurnos::class)->reprogramar($turno, $profesional, CarbonImmutable::parse($inicio), $por);
}

describe('servicio', function () {
    test('cambia el mismo turno, guarda el horario anterior y avisa al cliente', function () {
        $turno = reprogramar($this->turno, $this->beto, '2026-12-09 11:00');

        expect(Turno::count())->toBe(1)
            ->and($turno->id)->toBe($this->turno->id)
            ->and($turno->profesional_id)->toBe($this->beto->id)
            ->and($turno->inicio->format('Y-m-d H:i'))->toBe('2026-12-09 11:00')
            ->and($turno->fin->format('H:i'))->toBe('12:00')
            ->and($turno->inicio_anterior->format('Y-m-d H:i'))->toBe('2026-12-08 10:00')
            ->and($turno->reprogramado_por)->toBe(Turno::CANCELADO_POR_NEGOCIO)
            ->and($turno->estaConfirmado())->toBeTrue()
            ->and($turno->recordatorio_enviado_at)->toBeNull(); // el recordatorio se manda de nuevo

        Notification::assertSentTo($this->carla, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::REPROGRAMADO);
    });

    test('su propio horario no lo bloquea: se puede correr media hora', function () {
        $turno = reprogramar($this->turno, $this->ana, '2026-12-08 10:30');

        expect($turno->inicio->format('H:i'))->toBe('10:30');
    });

    test('usa la duración guardada en el turno aunque el servicio haya cambiado', function () {
        $this->servicio->update(['duracion_minutos' => 120]);

        $turno = reprogramar($this->turno, $this->ana, '2026-12-08 12:00');

        expect($turno->fin->format('H:i'))->toBe('13:00');
    });

    test('rechaza horarios ocupados, cerrados o el mismo horario', function (string $caso) {
        match ($caso) {
            'ocupado' => Turno::factory()->for($this->beto)->el('2026-12-09 11:00', 60)->create(),
            'cerrado' => Bloqueo::create(['fecha_desde' => '2026-12-09', 'fecha_hasta' => '2026-12-09']),
            'ausente' => Bloqueo::create(['profesional_id' => $this->beto->id, 'fecha_desde' => '2026-12-09', 'fecha_hasta' => '2026-12-09']),
            'fuera de horario' => null,
            'mismo' => null,
        };

        [$profesional, $inicio] = match ($caso) {
            'fuera de horario' => [$this->beto, '2026-12-09 15:00'],
            'mismo' => [$this->ana, '2026-12-08 10:00'],
            default => [$this->beto, '2026-12-09 11:00'],
        };

        expect(fn () => reprogramar($this->turno, $profesional, $inicio))->toThrow(ReservaRechazada::class);
        expect($this->turno->fresh()->inicio->format('Y-m-d H:i'))->toBe('2026-12-08 10:00');
        Notification::assertNothingSent();
    })->with(['ocupado', 'cerrado', 'ausente', 'fuera de horario', 'mismo']);

    test('no reprograma un profesional que no hace el servicio', function () {
        $sinCorte = Profesional::factory()->create();

        expect(fn () => reprogramar($this->turno, $sinCorte, '2026-12-09 11:00'))->toThrow(ReservaRechazada::class);
    });

    test('no reprograma turnos cancelados o que ya pasaron', function () {
        $this->turno->update(['estado' => Turno::CANCELADO]);
        expect(fn () => reprogramar($this->turno, $this->ana, '2026-12-09 11:00'))->toThrow(ReservaRechazada::class);

        $pasado = Turno::factory()->for($this->ana)->for($this->servicio)->el('2026-12-07 07:00', 60)->create();
        expect(fn () => reprogramar($pasado, $this->ana, '2026-12-09 11:00'))->toThrow(ReservaRechazada::class);
    });

    test('si el negocio reprograma un pendiente, queda confirmado', function () {
        $this->turno->update(['estado' => Turno::PENDIENTE]);

        expect(reprogramar($this->turno, $this->ana, '2026-12-09 11:00')->estaConfirmado())->toBeTrue();
    });

    test('el email dice el horario nuevo y el anterior', function () {
        $turno = reprogramar($this->turno, $this->beto, '2026-12-09 11:00');
        $mail = (new TurnoActualizado($turno, TurnoActualizado::REPROGRAMADO))->toMail($this->carla);

        expect($mail->subject)->toBe('Tu turno cambió: ahora es el Miércoles 9/12 a las 11:00')
            ->and(implode(' ', $mail->introLines))->toContain('El negocio cambió tu turno')
            ->toContain('**Con:** Beto')
            ->toContain('**Antes era:** Martes 8/12 a las 10:00')
            ->and($mail->actionText)->toBe('Ver mis turnos');
    });
});

describe('Agenda', function () {
    test('el admin ve "Reprogramar", elige profesional, día y hora, y confirma', function () {
        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->assertSee('Reprogramar')
            ->call('abrirReprogramar', $this->turno->id)
            ->assertSee('Reprogramar el turno de Carla')
            ->assertSet('nuevaFecha', '2026-12-08')
            ->assertSee('10:30')                       // corrido media hora, libre
            ->set('nuevoProfesionalId', (string) $this->beto->id)
            ->set('nuevaFecha', '2026-12-09')
            ->call('elegirHora', '11:00')
            ->call('confirmarReprogramar')
            ->assertSet('reprogramandoId', null)
            ->assertSee('Turno de Carla reprogramado para el Miércoles 9/12 a las 11:00');

        expect($this->turno->fresh()->profesional_id)->toBe($this->beto->id);
    });

    test('no ofrece el mismo horario con el mismo profesional', function () {
        $pantalla = Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->call('abrirReprogramar', $this->turno->id);

        expect($pantalla->viewData('reprogramar')['horas']->all())->not->toContain('10:00')->toContain('09:00');
    });

    test('si el horario se ocupó mientras elegía, muestra el error y no cambia nada', function () {
        $pantalla = Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->call('abrirReprogramar', $this->turno->id)
            ->set('nuevoProfesionalId', (string) $this->beto->id)
            ->set('nuevaFecha', '2026-12-09')
            ->call('elegirHora', '11:00');

        Turno::factory()->for($this->beto)->el('2026-12-09 11:00', 60)->create();

        $pantalla->call('confirmarReprogramar')
            ->assertSee('Ese horario se acaba de ocupar')
            ->assertSet('nuevaHora', '');

        expect($this->turno->fresh()->profesional_id)->toBe($this->ana->id);
    });

    test('el turno reprogramado lo dice en la Agenda y en Mis turnos', function () {
        reprogramar($this->turno, $this->ana, '2026-12-09 11:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)->call('irA', '2026-12-09')
            ->assertSee('Reprogramado. Antes era el Martes 8/12 a las 10:00.');

        Livewire::actingAs($this->carla)->test(MisTurnos::class)
            ->assertSee('Cambió de horario. Antes era el Martes 8/12 a las 10:00.');
    });

    test('el profesional no puede reprogramar', function () {
        Livewire::actingAs($this->ana->user)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->assertDontSee('Reprogramar')
            ->call('abrirReprogramar', $this->turno->id)
            ->assertSet('reprogramandoId', null);
    });
});
