<?php

use App\Exceptions\ReservaRechazada;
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
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 4, HU3: el cliente recibe un email cada vez que cambia su turno.
// "Ahora" es el lunes 7/12/2026 a las 08:00.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Notification::fake();

    Negocio::create([
        'nombre' => 'Peluquería Lola', 'direccion' => 'Av. Siempreviva 742',
        'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60,
    ]);
    HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '12:00']);

    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60, 'precio' => 8000]);
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->ana->servicios()->attach($this->corte);
    $this->admin = User::factory()->admin()->create();
    $this->carla = User::factory()->create(['name' => 'Carla']);
});

function reservarMartes(string $hora = '10:00'): Turno
{
    return app(ReservaDeTurnos::class)->reservar(
        test()->carla, test()->corte, test()->ana, CarbonImmutable::parse("2026-12-08 {$hora}"));
}

function avisoEnviado(User $cliente, string $tipo): void
{
    Notification::assertSentTo($cliente, TurnoActualizado::class, fn ($n) => $n->tipo === $tipo);
}

describe('cuándo se manda', function () {
    test('al reservar con confirmación automática: "Turno confirmado"', function () {
        reservarMartes();

        avisoEnviado($this->carla, TurnoActualizado::RESERVADO);
        Notification::assertSentTimes(TurnoActualizado::class, 1);
    });

    test('al reservar con confirmación manual: "Recibimos tu pedido"', function () {
        Negocio::query()->update(['confirmacion' => Negocio::CONFIRMACION_MANUAL]);
        Once::flush();

        reservarMartes();

        avisoEnviado($this->carla, TurnoActualizado::PENDIENTE);
    });

    test('si la reserva se rechaza (horario ocupado) no se manda nada', function () {
        reservarMartes();
        Notification::fake(); // empezar a contar de nuevo

        expect(fn () => reservarMartes())->toThrow(ReservaRechazada::class);

        Notification::assertNothingSent();
    });

    test('el admin aprueba, rechaza o cancela desde la Agenda', function () {
        Negocio::query()->update(['confirmacion' => Negocio::CONFIRMACION_MANUAL]);
        Once::flush();
        $aprobar = reservarMartes('09:00');
        $rechazar = reservarMartes('10:00');
        $aprobar->refresh();

        $agenda = Livewire::actingAs($this->admin)->test(Agenda::class, ['fecha' => '2026-12-08'])
            ->call('aprobar', $aprobar->id)
            ->call('rechazar', $rechazar->id);
        avisoEnviado($this->carla, TurnoActualizado::APROBADO);
        avisoEnviado($this->carla, TurnoActualizado::RECHAZADO);

        $agenda->call('cancelar', $aprobar->id);
        avisoEnviado($this->carla, TurnoActualizado::CANCELADO_POR_NEGOCIO);
    });

    test('el cliente cancela desde "Mis turnos" y recibe el comprobante', function () {
        $turno = reservarMartes();

        Livewire::actingAs($this->carla)->test(MisTurnos::class)->call('cancelar', $turno->id);

        avisoEnviado($this->carla, TurnoActualizado::CANCELADO_POR_CLIENTE);
    });

    test('el email le llega solo al cliente del turno', function () {
        reservarMartes();

        Notification::assertNotSentTo([$this->admin, $this->ana->user], TurnoActualizado::class);
    });

    test('dentro de una transacción se encola recién al confirmarla', function () {
        $aviso = new TurnoActualizado(Turno::factory()->for($this->carla, 'cliente')->create(), TurnoActualizado::RESERVADO);

        expect($aviso->afterCommit)->toBeTrue();
    });
});

describe('contenido', function () {
    function emailDe(Turno $turno, string $tipo)
    {
        return (new TurnoActualizado($turno, $tipo))->toMail($turno->cliente);
    }

    test('el email de reserva trae el detalle y el botón a "Mis turnos"', function () {
        $mail = emailDe(reservarMartes(), TurnoActualizado::RESERVADO);
        $html = (string) $mail->render();

        expect($mail->subject)->toBe('Turno confirmado: Martes 8/12 a las 10:00')
            ->and($mail->greeting)->toBe('¡Hola, Carla!')
            ->and($mail->actionText)->toBe('Ver mis turnos')
            ->and($mail->actionUrl)->toBe(route('mis-turnos'))
            ->and($html)->toContain('Corte')->toContain('Ana')->toContain('$ 8.000')
            ->toContain('Av. Siempreviva 742')
            ->toContain('hasta 24 horas antes');
    });

    test('si el cliente no puede cancelar, no menciona el plazo', function () {
        Negocio::query()->update(['cliente_puede_cancelar' => false]);
        Once::flush();

        expect((string) emailDe(reservarMartes(), TurnoActualizado::RESERVADO)->render())
            ->not->toContain('cancelalo desde');
    });

    test('asunto y botón de cada caso', function (string $tipo, string $asunto, string $boton) {
        $mail = emailDe(reservarMartes(), $tipo);

        expect($mail->subject)->toBe($asunto)->and($mail->actionText)->toBe($boton);
    })->with([
        [TurnoActualizado::PENDIENTE, 'Recibimos tu pedido de turno: Martes 8/12 a las 10:00', 'Ver mis turnos'],
        [TurnoActualizado::APROBADO, 'Turno confirmado: Martes 8/12 a las 10:00', 'Ver mis turnos'],
        [TurnoActualizado::RECHAZADO, 'No pudimos darte el turno del Martes 8/12 a las 10:00', 'Reservar otro turno'],
        [TurnoActualizado::CANCELADO_POR_NEGOCIO, 'Turno cancelado: Martes 8/12 a las 10:00', 'Reservar otro turno'],
        [TurnoActualizado::CANCELADO_POR_CLIENTE, 'Cancelaste tu turno: Martes 8/12 a las 10:00', 'Reservar otro turno'],
    ]);

    test('un tipo desconocido es un error de programación', function () {
        new TurnoActualizado(reservarMartes(), 'otro');
    })->throws(InvalidArgumentException::class);
});

test('de punta a punta con la cola database: la reserva queda en "jobs" hasta que corre la tarea', function () {
    config(['queue.default' => 'database']);
    Notification::swap(new ChannelManager(app())); // envío real (mailer "array"), sin el fake

    reservarMartes();
    expect(DB::table('jobs')->count())->toBe(3); // cliente + aviso a Ana y al admin (Paso 5)

    $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});
