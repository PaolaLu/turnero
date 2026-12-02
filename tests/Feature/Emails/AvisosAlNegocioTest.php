<?php

use App\Livewire\Admin\ReglasReserva;
use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\AvisoAlNegocio;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 4, HU5: el admin y/o el profesional se enteran por email de turnos nuevos y cancelaciones.
// "Ahora" es el lunes 7/12/2026 a las 08:00.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Notification::fake();

    Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60]);
    HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '12:00']);

    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60]);
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->ana->servicios()->attach($this->corte);
    $this->admin = User::factory()->admin()->create();
    $this->carla = User::factory()->create(['name' => 'Carla', 'email' => 'carla@test.com', 'telefono' => '11 2345 6789']);
});

function reservarParaAvisos(string $hora = '10:00'): Turno
{
    return app(ReservaDeTurnos::class)->reservar(
        test()->carla, test()->corte, test()->ana, CarbonImmutable::parse("2026-12-08 {$hora}"));
}

function reglaAvisos(string $valor): void
{
    Negocio::query()->update(['avisos_negocio' => $valor]);
    Once::flush();
}

function avisoAlNegocio(User $usuario, string $tipo): void
{
    Notification::assertSentTo($usuario, AvisoAlNegocio::class, fn ($n) => $n->tipo === $tipo);
}

describe('regla en "Mi negocio"', function () {
    test('viene en "al profesional y al administrador" y el admin la cambia', function () {
        expect(Negocio::actual()->avisos_negocio)->toBe(Negocio::AVISAR_AMBOS);

        Livewire::actingAs($this->admin)->test(ReglasReserva::class)
            ->assertSee('Avisos por email al negocio')
            ->set('avisos_negocio', Negocio::AVISAR_ADMIN)
            ->call('guardar')
            ->assertHasNoErrors();

        expect(Negocio::first()->avisos_negocio)->toBe(Negocio::AVISAR_ADMIN);
    });

    test('solo acepta valores de la lista', function () {
        Livewire::actingAs($this->admin)->test(ReglasReserva::class)
            ->set('avisos_negocio', 'todos')
            ->call('guardar')
            ->assertHasErrors(['avisos_negocio' => 'in']);
    });
});

describe('cuándo se avisa', function () {
    test('turno nuevo: al profesional y al admin', function () {
        reservarParaAvisos();

        avisoAlNegocio($this->ana->user, AvisoAlNegocio::NUEVO);
        avisoAlNegocio($this->admin, AvisoAlNegocio::NUEVO);
        Notification::assertNotSentTo($this->carla, AvisoAlNegocio::class);
    });

    test('con confirmación manual: "Turno para aprobar"', function () {
        Negocio::query()->update(['confirmacion' => Negocio::CONFIRMACION_MANUAL]);
        Once::flush();

        reservarParaAvisos();

        avisoAlNegocio($this->admin, AvisoAlNegocio::PARA_APROBAR);
    });

    test('el cliente cancela desde "Mis turnos"', function () {
        $turno = reservarParaAvisos();
        Notification::fake();

        Livewire::actingAs($this->carla)->test(MisTurnos::class)->call('cancelar', $turno->id);

        avisoAlNegocio($this->ana->user, AvisoAlNegocio::CANCELADO_POR_CLIENTE);
        avisoAlNegocio($this->admin, AvisoAlNegocio::CANCELADO_POR_CLIENTE);
    });

    test('si el que cancela es el negocio, no se avisa al negocio', function () {
        $turno = reservarParaAvisos();
        Notification::fake();

        Livewire::actingAs($this->admin)->test(Agenda::class, ['fecha' => '2026-12-08'])->call('cancelar', $turno->id);

        Notification::assertNotSentTo([$this->admin, $this->ana->user], AvisoAlNegocio::class);
    });
});

describe('a quién', function () {
    test('según la regla', function (string $regla, bool $alProfesional, bool $alAdmin) {
        reglaAvisos($regla);

        reservarParaAvisos();

        expect(Notification::sent($this->ana->user, AvisoAlNegocio::class)->count())->toBe($alProfesional ? 1 : 0)
            ->and(Notification::sent($this->admin, AvisoAlNegocio::class)->count())->toBe($alAdmin ? 1 : 0);
    })->with([
        'ambos' => [Negocio::AVISAR_AMBOS, true, true],
        'solo profesional' => [Negocio::AVISAR_PROFESIONAL, true, false],
        'solo admin' => [Negocio::AVISAR_ADMIN, false, true],
        'nadie' => [Negocio::AVISAR_NADIE, false, false],
    ]);

    test('si el admin también atiende, recibe un solo email', function () {
        $propio = Profesional::factory()->for($this->admin)->create();
        $propio->servicios()->attach($this->corte);

        app(ReservaDeTurnos::class)->reservar($this->carla, $this->corte, $propio, CarbonImmutable::parse('2026-12-08 10:00'));

        expect(Notification::sent($this->admin, AvisoAlNegocio::class)->count())->toBe(1);
    });

    test('un profesional desactivado no recibe avisos', function () {
        $turno = Turno::factory()->for($this->ana)->for($this->carla, 'cliente')->create();
        $this->ana->update(['activo' => false]);

        expect($turno->fresh()->destinatariosDelNegocio()->pluck('id')->all())->toBe([$this->admin->id]);
    });
});

describe('contenido', function () {
    test('detalle, datos del cliente, responder al cliente y botón a la Agenda de ese día', function () {
        $turno = reservarParaAvisos();
        $mail = (new AvisoAlNegocio($turno, AvisoAlNegocio::NUEVO))->toMail($this->ana->user);
        $html = (string) $mail->render();

        expect($mail->subject)->toBe('Nuevo turno: Martes 8/12 a las 10:00')
            ->and($mail->greeting)->toBe('¡Hola, Ana!')
            ->and($mail->replyTo)->toBe([['carla@test.com', 'Carla']])
            ->and($mail->actionText)->toBe('Ver en la Agenda')
            ->and($mail->actionUrl)->toBe(route('agenda', ['dia' => '2026-12-08']))
            ->and($html)->toContain('Carla reservó un turno')->toContain('Corte')->toContain('11 2345 6789');
    });

    test('asunto y botón de cada caso', function (string $tipo, string $asunto, string $boton) {
        $mail = (new AvisoAlNegocio(reservarParaAvisos(), $tipo))->toMail($this->admin);

        expect($mail->subject)->toBe($asunto)->and($mail->actionText)->toBe($boton);
    })->with([
        [AvisoAlNegocio::PARA_APROBAR, 'Turno para aprobar: Martes 8/12 a las 10:00', 'Aprobar o rechazar'],
        [AvisoAlNegocio::CANCELADO_POR_CLIENTE, 'Turno cancelado por el cliente: Martes 8/12 a las 10:00', 'Ver en la Agenda'],
    ]);

    test('al profesional el pedido para aprobar le avisa que lo aprueba el admin', function () {
        $mail = (new AvisoAlNegocio(reservarParaAvisos(), AvisoAlNegocio::PARA_APROBAR))->toMail($this->ana->user);

        expect($mail->introLines[0])->toContain('El administrador lo tiene que aprobar')
            ->and($mail->actionText)->toBe('Ver en la Agenda');
    });

    test('sin teléfono muestra el email del cliente', function () {
        $this->carla->update(['telefono' => null]);
        $html = (string) (new AvisoAlNegocio(reservarParaAvisos(), AvisoAlNegocio::NUEVO))->toMail($this->admin)->render();

        expect($html)->toContain('carla@test.com');
    });
});
