<?php

use App\Livewire\Admin\ReglasReserva;
use App\Models\Negocio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\TurnoActualizado;
use App\Services\Recordatorios;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 4, HU4: recordatorio por email antes del turno.
// "Ahora" es el lunes 7/12/2026 a las 10:00. Los turnos se reservaron el 1/12.

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00'));
    Negocio::create(['nombre' => 'Lola', 'telefono' => '11 4444 5555']);
    $this->carla = User::factory()->create();
});

function turnoRecordable(string $inicio, array $datos = []): Turno
{
    return Turno::factory()->for(test()->carla, 'cliente')->el($inicio)
        ->create(['created_at' => '2026-12-01 12:00', ...$datos]);
}

function recordatorios(): int
{
    return app(Recordatorios::class)->enviarPendientes();
}

function reglaRecordatorio(int $horas): void
{
    Negocio::query()->update(['horas_recordatorio' => $horas]);
    Once::flush();
}

describe('regla en "Mi negocio"', function () {
    test('viene en 24 horas antes y el admin la cambia', function () {
        expect(Negocio::actual()->horas_recordatorio)->toBe(24);

        Livewire::actingAs(User::factory()->admin()->create())->test(ReglasReserva::class)
            ->assertSee('Recordatorio por email')
            ->set('horas_recordatorio', 0)
            ->call('guardar')
            ->assertHasNoErrors();

        expect(Negocio::first()->horas_recordatorio)->toBe(0);
    });

    test('solo acepta valores de la lista', function () {
        Livewire::actingAs(User::factory()->admin()->create())->test(ReglasReserva::class)
            ->set('horas_recordatorio', 5)
            ->call('guardar')
            ->assertHasErrors(['horas_recordatorio' => 'in']);
    });
});

describe('a quién se le manda', function () {
    test('a los turnos confirmados que empiezan dentro de las próximas 24 horas', function () {
        $manana = turnoRecordable('2026-12-08 09:30');   // en 23,5 h: sí
        $pasado = turnoRecordable('2026-12-08 10:30');   // en 24,5 h: todavía no

        expect(recordatorios())->toBe(1);

        Notification::assertSentTo($this->carla, TurnoActualizado::class,
            fn ($n) => $n->tipo === TurnoActualizado::RECORDATORIO && $n->turno->is($manana));
        expect($manana->fresh()->recordatorio_enviado_at)->not->toBeNull()
            ->and($pasado->fresh()->recordatorio_enviado_at)->toBeNull();
    });

    test('uno solo por turno, aunque la tarea corra muchas veces', function () {
        turnoRecordable('2026-12-08 09:00');

        expect(recordatorios())->toBe(1)
            ->and(recordatorios())->toBe(0);
        Notification::assertCount(1);
    });

    test('el turno que entra en la ventana más tarde recibe el suyo en esa pasada', function () {
        turnoRecordable('2026-12-08 11:00');
        expect(recordatorios())->toBe(0);

        $this->travelTo(CarbonImmutable::parse('2026-12-07 11:15'));
        expect(recordatorios())->toBe(1);
    });

    test('no se recuerdan turnos pendientes, cancelados ni pasados', function () {
        turnoRecordable('2026-12-08 09:00', ['estado' => Turno::PENDIENTE]);
        Turno::factory()->for($this->carla, 'cliente')->cancelado()->el('2026-12-08 09:00')->create(['created_at' => '2026-12-01 12:00']);
        turnoRecordable('2026-12-07 09:00'); // ya pasó

        expect(recordatorios())->toBe(0);
        Notification::assertNothingSent();
    });

    test('no se recuerda un turno reservado cuando ya faltaba menos que el plazo', function () {
        turnoRecordable('2026-12-07 15:00', ['created_at' => '2026-12-07 09:00']);

        expect(recordatorios())->toBe(0);
    });

    test('con "No mandar" no sale ninguno', function () {
        reglaRecordatorio(0);
        turnoRecordable('2026-12-07 15:00');

        expect(recordatorios())->toBe(0);
    });

    test('con "2 horas antes" usa esa ventana', function () {
        reglaRecordatorio(2);
        turnoRecordable('2026-12-07 11:30');
        turnoRecordable('2026-12-07 13:00');

        expect(recordatorios())->toBe(1);
    });
});

describe('email', function () {
    test('asunto, detalle y botón a "Mis turnos"', function () {
        $turno = turnoRecordable('2026-12-08 09:30');
        $mail = (new TurnoActualizado($turno, TurnoActualizado::RECORDATORIO))->toMail($this->carla);

        expect($mail->subject)->toBe('Recordatorio de tu turno: Martes 8/12 a las 09:30')
            ->and($mail->actionText)->toBe('Ver mis turnos');
    });

    test('si ya no puede cancelar desde la web, le da el teléfono del negocio', function () {
        // Faltan 23,5 h y el plazo para cancelar es 24 h.
        $html = (string) (new TurnoActualizado(turnoRecordable('2026-12-08 09:30'), TurnoActualizado::RECORDATORIO))
            ->toMail($this->carla)->render();

        expect($html)->toContain('avisale al negocio al 11 4444 5555')
            ->not->toContain('cancelalo desde');
    });

    test('si todavía está en plazo, le dice que puede cancelar desde "Mis turnos"', function () {
        reglaRecordatorio(48);
        $html = (string) (new TurnoActualizado(turnoRecordable('2026-12-09 09:00'), TurnoActualizado::RECORDATORIO))
            ->toMail($this->carla)->render();

        expect($html)->toContain('cancelalo desde');
    });
});

describe('tarea programada', function () {
    test('corre cada 15 minutos y no se superpone', function () {
        $tarea = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'turnero:recordatorios'));

        expect($tarea->expression)->toBe('*/15 * * * *')
            ->and($tarea->withoutOverlapping)->toBeTrue();
    });

    test('el comando informa cuántos puso en la cola', function () {
        turnoRecordable('2026-12-08 09:00');

        $this->artisan('turnero:recordatorios')
            ->expectsOutput('1 recordatorio puesto en la cola.')
            ->assertSuccessful();
    });
});
