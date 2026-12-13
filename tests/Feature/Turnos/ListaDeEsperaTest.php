<?php

use App\Exceptions\EsperaRechazada;
use App\Livewire\Admin\ReglasReserva;
use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Livewire\ReservarTurno;
use App\Models\Espera;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\LugarLiberado;
use App\Services\ListaDeEspera;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 8, HU2: lista de espera para los días completos.
// "Ahora" es el lunes 7/12/2026 a las 08:00. Se atiende de lunes a viernes de 9 a 12, turnos de 1 hora.
// Ana y Beto hacen Corte. El martes 8/12 está completo (3 turnos de cada uno).

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60, 'dias_maximos' => 14]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '12:00']);
    }

    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60]);
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->beto = Profesional::factory()->create();
    $this->beto->user->update(['name' => 'Beto']);
    $this->corte->profesionales()->attach([$this->ana->id, $this->beto->id]);

    $this->admin = User::factory()->admin()->create();
    $this->carla = User::factory()->create(['name' => 'Carla']);
    $this->otro = User::factory()->create(['name' => 'Otro']);

    // Martes completo.
    foreach ([$this->ana, $this->beto] as $profesional) {
        foreach (['09:00', '10:00', '11:00'] as $hora) {
            Turno::factory()->for($profesional)->for($this->corte)->for($this->otro, 'cliente')
                ->el("2026-12-08 {$hora}", 60)->create();
        }
    }
});

function reglaEspera(array $cambios): void
{
    Negocio::query()->update($cambios);
    Once::flush();
}

function anotar(User $cliente, ?Profesional $profesional = null, string $fecha = '2026-12-08'): Espera
{
    return app(ListaDeEspera::class)->anotar($cliente, Servicio::firstWhere('nombre', 'Corte'), $profesional, CarbonImmutable::parse($fecha));
}

describe('regla', function () {
    test('viene activada y el admin la puede desactivar', function () {
        expect(Negocio::actual()->lista_de_espera)->toBeTrue();

        Livewire::actingAs($this->admin)->test(ReglasReserva::class)
            ->assertSet('lista_de_espera', true)
            ->set('lista_de_espera', false)
            ->call('guardar')
            ->assertHasNoErrors();

        Once::flush();
        expect(Negocio::actual()->lista_de_espera)->toBeFalse();
    });

    test('desactivada, la reserva no ofrece anotarse', function () {
        reglaEspera(['lista_de_espera' => false]);

        Livewire::actingAs($this->carla)->test(ReservarTurno::class)
            ->call('elegirServicio', $this->corte->id)
            ->call('elegirProfesional', ReservarTurno::CUALQUIERA)
            ->assertDontSee('Anotate en la lista de espera');

        expect(fn () => anotar($this->carla))->toThrow(EsperaRechazada::class, 'no usa lista de espera');
    });
});

describe('anotarse', function () {
    test('el cliente se anota desde el paso del día', function () {
        Livewire::actingAs($this->carla)->test(ReservarTurno::class)
            ->call('elegirServicio', $this->corte->id)
            ->call('elegirProfesional', (string) $this->ana->id)
            ->assertSee('Anotate en la lista de espera')
            ->set('fechaEspera', '2026-12-08')
            ->call('anotarEnEspera')
            ->assertSet('anotadoEnEspera', true)
            ->assertSee('te anotamos en la lista de espera del Martes 8/12');

        $espera = Espera::sole();
        expect($espera->cliente_id)->toBe($this->carla->id)
            ->and($espera->profesional_id)->toBe($this->ana->id)
            ->and($espera->fecha->toDateString())->toBe('2026-12-08');
    });

    test('con "Cualquiera" queda sin profesional', function () {
        Livewire::actingAs($this->carla)->test(ReservarTurno::class)
            ->call('elegirServicio', $this->corte->id)
            ->call('elegirProfesional', ReservarTurno::CUALQUIERA)
            ->set('fechaEspera', '2026-12-08')
            ->call('anotarEnEspera');

        expect(Espera::sole()->profesional_id)->toBeNull();
    });

    test('si el día elegido se llenó, ofrece anotarse en ese día', function () {
        $reserva = Livewire::actingAs($this->carla)->test(ReservarTurno::class)
            ->call('elegirServicio', $this->corte->id)
            ->call('elegirProfesional', (string) $this->ana->id)
            ->call('elegirDia', '2026-12-09');

        // Mientras elegía, alguien ocupó los 3 horarios de Ana del miércoles.
        foreach (['09:00', '10:00', '11:00'] as $hora) {
            Turno::factory()->for($this->ana)->for($this->corte)->for($this->otro, 'cliente')->el("2026-12-09 {$hora}", 60)->create();
        }

        $reserva->call('$refresh')
            ->assertSee('Avisarme si se libera un lugar ese día')
            ->call('anotarEnEspera', '2026-12-09')
            ->assertSee('te anotamos');

        expect(Espera::sole()->fecha->toDateString())->toBe('2026-12-09');
    });

    test('no se anota si ese día hay lugar', function () {
        expect(fn () => anotar($this->carla, null, '2026-12-09'))->toThrow(EsperaRechazada::class, 'todavía hay horarios libres');
    });

    test('con un profesional puntual mira solo sus horarios', function () {
        foreach (['09:00', '10:00', '11:00'] as $hora) {
            Turno::factory()->for($this->ana)->for($this->corte)->for($this->otro, 'cliente')->el("2026-12-09 {$hora}", 60)->create();
        }

        // Ana está completa el miércoles, pero Beto no.
        expect(anotar($this->carla, $this->ana, '2026-12-09'))->toBeInstanceOf(Espera::class)
            ->and(fn () => anotar($this->carla, null, '2026-12-09'))->toThrow(EsperaRechazada::class, 'todavía hay horarios libres');
    });

    test('no se anota en un día que no se atiende ni fuera del plazo de reserva', function () {
        expect(fn () => anotar($this->carla, null, '2026-12-12'))->toThrow(EsperaRechazada::class, 'no se atiende')
            ->and(fn () => anotar($this->carla, null, '2026-12-06'))->toThrow(EsperaRechazada::class, 'dentro de las fechas')
            ->and(fn () => anotar($this->carla, null, '2026-12-25'))->toThrow(EsperaRechazada::class, 'dentro de las fechas');
    });

    test('no se anota dos veces en lo mismo', function () {
        anotar($this->carla);

        expect(fn () => anotar($this->carla))->toThrow(EsperaRechazada::class, 'Ya estás en la lista')
            ->and(anotar($this->carla, $this->ana))->toBeInstanceOf(Espera::class); // con otro profesional sí
    });

    test('hasta 5 anotaciones por cliente', function () {
        foreach (['2026-12-09', '2026-12-10', '2026-12-11', '2026-12-14', '2026-12-15'] as $dia) {
            foreach ([$this->ana, $this->beto] as $profesional) {
                foreach (['09:00', '10:00', '11:00'] as $hora) {
                    Turno::factory()->for($profesional)->for($this->corte)->for($this->otro, 'cliente')->el("{$dia} {$hora}", 60)->create();
                }
            }
        }
        foreach (['2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-14'] as $dia) {
            anotar($this->carla, null, $dia);
        }

        expect(fn () => anotar($this->carla, null, '2026-12-15'))->toThrow(EsperaRechazada::class, 'es el máximo');
    });
});

describe('aviso cuando se libera un lugar', function () {
    test('al cancelar un turno, les llega el email a los anotados de ese día que entran', function () {
        Notification::fake();
        $deAna = anotar($this->carla, $this->ana);
        $cualquiera = anotar($this->otro);
        $deBeto = anotar($cliente3 = User::factory()->create(), $this->beto);

        Turno::where('profesional_id', $this->ana->id)->first()->cancelar(Turno::CANCELADO_POR_CLIENTE);

        Notification::assertSentTo($this->carla, LugarLiberado::class);
        Notification::assertSentTo($this->otro, LugarLiberado::class);
        Notification::assertNotSentTo($cliente3, LugarLiberado::class); // Beto sigue completo
        expect($deAna->fresh()->avisado_at)->not->toBeNull()
            ->and($deBeto->fresh()->avisado_at)->toBeNull();
    });

    test('no repite el email a la misma persona antes de una hora', function () {
        Notification::fake();
        anotar($this->carla);
        [$uno, $dos] = Turno::where('profesional_id', $this->ana->id)->take(2)->get();

        $uno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        $this->travel(30)->minutes();
        $dos->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        Notification::assertSentToTimes($this->carla, LugarLiberado::class, 1);

        // Pasada la hora, una nueva cancelación vuelve a avisar (el lugar sigue libre).
        $this->travel(31)->minutes();
        Turno::where('profesional_id', $this->beto->id)->first()->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        Notification::assertSentToTimes($this->carla, LugarLiberado::class, 2);
    });

    test('al reprogramar un turno a otro día, avisa por el horario que dejó', function () {
        Notification::fake();
        anotar($this->carla);
        $turno = Turno::where('profesional_id', $this->ana->id)->first();

        app(ReservaDeTurnos::class)->reprogramar($turno, $this->ana, CarbonImmutable::parse('2026-12-09 09:00'), Turno::CANCELADO_POR_NEGOCIO);

        Notification::assertSentTo($this->carla, LugarLiberado::class);
    });

    test('con la regla desactivada no avisa', function () {
        Notification::fake();
        anotar($this->carla);
        reglaEspera(['lista_de_espera' => false]);

        Turno::where('profesional_id', $this->ana->id)->first()->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        Notification::assertNotSentTo($this->carla, LugarLiberado::class);
    });

    test('el email trae el día y un link que lleva directo a elegir la hora', function () {
        $espera = anotar($this->carla, $this->ana);
        $mail = (new LugarLiberado($espera))->toMail($this->carla);

        expect($mail->subject)->toBe('Se liberó un lugar el Martes 8/12')
            ->and($mail->actionUrl)->toContain('servicio='.$this->corte->id)
            ->and($mail->actionUrl)->toContain('profesional='.$this->ana->id)
            ->and($mail->actionUrl)->toContain('dia=2026-12-08');

        Turno::where('profesional_id', $this->ana->id)->first()->update(['estado' => Turno::CANCELADO]);

        $this->actingAs($this->carla)
            ->get('/reservar?servicio='.$this->corte->id.'&profesional='.$this->ana->id.'&dia=2026-12-08')
            ->assertOk()
            ->assertSee('Elegí la hora')
            ->assertSee('09:00');
    });

    test('al reservar ese servicio ese día, deja de esperar', function () {
        Notification::fake();
        anotar($this->carla);
        Turno::where('profesional_id', $this->ana->id)->first()->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        app(ReservaDeTurnos::class)->reservar($this->carla, $this->corte, $this->ana, CarbonImmutable::parse('2026-12-08 09:00'));

        expect(Espera::count())->toBe(0);
    });
});

describe('Mis turnos', function () {
    test('el cliente ve sus anotaciones y se borra', function () {
        $espera = anotar($this->carla, $this->ana);
        anotar($this->otro);

        Livewire::actingAs($this->carla)->test(MisTurnos::class)
            ->assertSee('En lista de espera')
            ->assertSee('Martes 8/12')
            ->assertSee('Corte con Ana')
            ->call('borrarEspera', $espera->id)
            ->assertSee('ya no estás en la lista de espera del Martes 8/12')
            ->assertDontSee('En lista de espera');

        expect(Espera::count())->toBe(1);
    });

    test('no puede borrar la anotación de otro', function () {
        $ajena = anotar($this->otro);

        Livewire::actingAs($this->carla)->test(MisTurnos::class)->call('borrarEspera', $ajena->id);

        expect($ajena->fresh())->not->toBeNull();
    });
});

describe('Agenda', function () {
    test('el admin ve cuánta gente espera ese día', function () {
        anotar($this->carla, $this->ana);
        anotar($this->otro, $this->beto);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->assertSee('2 personas esperan un lugar este día')
            ->assertSee('Carla · Corte con Ana');
    });

    test('el profesional ve los suyos y los de "cualquiera"', function () {
        anotar($this->carla, $this->ana);
        anotar($this->otro);

        Livewire::actingAs($this->beto->user)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->assertSee('1 persona espera un lugar este día')
            ->assertSee('Otro · Corte con cualquier profesional')
            ->assertDontSee('Carla');
    });
});

test('el cron borra las anotaciones de días pasados', function () {
    anotar($this->carla);
    anotar($this->otro, null, '2026-12-08');
    $this->travelTo(CarbonImmutable::parse('2026-12-09 03:00'));
    Espera::create(['cliente_id' => $this->carla->id, 'servicio_id' => $this->corte->id, 'fecha' => '2026-12-10']);

    $this->artisan('turnero:limpiar-esperas')->expectsOutput('2 anotaciones vencidas borradas.')->assertSuccessful();

    expect(Espera::count())->toBe(1);
});
