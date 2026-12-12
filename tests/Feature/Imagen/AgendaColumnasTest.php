<?php

use App\Livewire\Agenda;
use App\Models\Bloqueo;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Services\GrillaDeAgenda;
use Carbon\CarbonImmutable;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 7, HU5: agenda del día con una columna por profesional ("Columnas") además de la Lista.
// "Hoy" es el lunes 7/12/2026. El negocio atiende los lunes de 9 a 13.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Negocio::create(['nombre' => 'Lola', 'intervalo_minutos' => 30]);
    HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '09:00', 'cierre' => '13:00']);

    $this->admin = User::factory()->admin()->create();
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->beto = Profesional::factory()->create();
    $this->beto->user->update(['name' => 'Beto']);
    $this->corte = Servicio::factory()->create(['nombre' => 'Corte']);
    $this->carla = User::factory()->create(['name' => 'Carla']);
});

function turnoColumnas(Profesional $profesional, string $inicio, int $minutos = 30, array $datos = []): Turno
{
    return Turno::factory()->for($profesional)->for(test()->corte)->for(test()->carla, 'cliente')
        ->el($inicio, $minutos)->create($datos);
}

/** Arma la grilla del lunes como lo hace la Agenda. */
function grillaDelLunes(?array $profesionales = null): array
{
    $dia = CarbonImmutable::parse('2026-12-07');
    $profesionales = collect($profesionales ?? [test()->ana, test()->beto])->each->load('user');
    $turnos = Turno::with('cliente', 'servicio', 'profesional.user')->whereDate('inicio', $dia)->get();

    return (new GrillaDeAgenda)->armar($dia, $profesionales, $turnos, Bloqueo::entreDias($dia, $dia)->get());
}

describe('cálculo de la grilla', function () {
    test('una columna por profesional y una fila por intervalo, de la apertura al cierre', function () {
        $grilla = grillaDelLunes();

        expect($grilla['vacia'])->toBeFalse()
            ->and($grilla['columnas'])->toHaveCount(2)
            ->and($grilla['minutosPorFila'])->toBe(30)
            ->and($grilla['filas'])->toBe(['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30'])
            ->and(array_column($grilla['horas'], 'texto'))->toBe(['09:00', '10:00', '11:00', '12:00']);
    });

    test('el turno queda en su lugar y con el alto de su duración', function () {
        turnoColumnas($this->ana, '2026-12-07 10:00', 60);
        turnoColumnas($this->ana, '2026-12-07 11:10', 20); // no cae justo en una fila

        $bloques = grillaDelLunes()['columnas'][0]['turnos'];

        // 4 horas en total: 10:00 está al 25 % y una hora ocupa el 25 %.
        expect($bloques[0]['top'])->toEqual(25)->and($bloques[0]['alto'])->toEqual(25)
            ->and(round($bloques[1]['top'], 2))->toEqual(54.17);
    });

    test('con intervalos muy chicos las filas son de 15 minutos como mínimo', function () {
        Negocio::query()->update(['intervalo_minutos' => 5]);
        Once::flush();

        expect(grillaDelLunes()['minutosPorFila'])->toBe(GrillaDeAgenda::MINUTOS_MINIMOS_POR_FILA);
    });

    test('marca en gris las horas en que un profesional no atiende', function () {
        $this->beto->update(['horario_propio' => true]);
        $this->beto->horarios()->create(['dia_semana' => 1, 'apertura' => '11:00', 'cierre' => '13:00']);

        $grises = grillaDelLunes()['columnas'][1]['grises'];

        expect($grises)->toHaveCount(1)
            ->and($grises[0])->toMatchArray(['tipo' => 'fuera', 'top' => 0.0, 'alto' => 50.0]);
    });

    test('los cierres del negocio van en todas las columnas y las ausencias solo en la del profesional', function () {
        Bloqueo::create(['fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07', 'hora_desde' => '12:00', 'hora_hasta' => '13:00', 'motivo' => 'Inventario']);
        Bloqueo::create(['profesional_id' => $this->ana->id, 'fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07', 'hora_desde' => '09:00', 'hora_hasta' => '10:00', 'motivo' => 'Médico']);

        $columnas = grillaDelLunes()['columnas'];

        expect(collect($columnas[0]['grises'])->pluck('texto')->all())->toContain('Cerrado: Inventario', 'Ausente: Médico')
            ->and(collect($columnas[1]['grises'])->pluck('texto')->all())->toBe(['Cerrado: Inventario']);
    });

    test('los cancelados no ocupan lugar en la grilla', function () {
        turnoColumnas($this->ana, '2026-12-07 10:00')->cancelar(Turno::CANCELADO_POR_CLIENTE);

        expect(grillaDelLunes()['columnas'][0]['turnos'])->toBe([]);
    });

    test('un día cerrado y sin turnos queda vacío', function () {
        $dia = CarbonImmutable::parse('2026-12-13'); // domingo

        $grilla = (new GrillaDeAgenda)->armar($dia, collect([$this->ana->load('user')]), collect(), collect());

        expect($grilla['vacia'])->toBeTrue();
    });

    test('un turno fuera del horario agranda la grilla para que se vea', function () {
        turnoColumnas($this->ana, '2026-12-07 14:00', 60);

        expect(grillaDelLunes()['filas'])->toContain('14:30')->not->toContain('15:00');
    });
});

describe('pantalla', function () {
    test('arranca en Lista y se cambia a Columnas', function () {
        turnoColumnas($this->ana, '2026-12-07 10:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSet('vista', Agenda::LISTA)
            ->assertDontSee('Tocá un turno')
            ->call('cambiarVista', Agenda::COLUMNAS)
            ->assertSet('vista', Agenda::COLUMNAS)
            ->assertSeeInOrder(['Ana', 'Beto'])
            ->assertSee('10:00 Carla')
            ->assertSee('Tocá un turno');
    });

    test('la vista queda en la URL y una vista inválida vuelve a Lista', function () {
        Livewire::withQueryParams(['vista' => 'columnas'])->actingAs($this->admin)->test(Agenda::class)
            ->assertSet('vista', Agenda::COLUMNAS);
        Livewire::withQueryParams(['vista' => 'cualquiera'])->actingAs($this->admin)->test(Agenda::class)
            ->assertSet('vista', Agenda::LISTA);
    });

    test('al tocar un turno se ven sus datos y acciones', function () {
        $turno = turnoColumnas($this->ana, '2026-12-07 10:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('cambiarVista', Agenda::COLUMNAS)
            ->assertDontSee('Turno elegido')
            ->call('seleccionar', $turno->id)
            ->assertSee('Turno elegido')
            ->assertSee('Cancelar turno')
            ->assertSee('Reprogramar')
            ->call('seleccionar', $turno->id)
            ->assertDontSee('Turno elegido');
    });

    test('el filtro de profesional deja una sola columna', function () {
        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->set('profesionalId', (string) $this->beto->id)
            ->call('cambiarVista', Agenda::COLUMNAS)
            ->assertViewHas('grilla', fn ($grilla) => count($grilla['columnas']) === 1
                && $grilla['columnas'][0]['profesional']->is($this->beto));
    });

    test('un profesional inactivo aparece solo si tiene turnos ese día', function () {
        $this->beto->update(['activo' => false]);

        Livewire::actingAs($this->admin)->test(Agenda::class)->call('cambiarVista', Agenda::COLUMNAS)
            ->assertViewHas('grilla', fn ($g) => count($g['columnas']) === 1);

        turnoColumnas($this->beto, '2026-12-07 11:00');

        Livewire::actingAs($this->admin)->test(Agenda::class)->call('cambiarVista', Agenda::COLUMNAS)
            ->assertViewHas('grilla', fn ($g) => count($g['columnas']) === 2);
    });

    test('el profesional ve solo su columna y no puede abrir turnos ajenos', function () {
        $ajeno = turnoColumnas($this->beto, '2026-12-07 10:00');

        Livewire::actingAs($this->ana->user)->test(Agenda::class)
            ->call('cambiarVista', Agenda::COLUMNAS)
            ->assertViewHas('grilla', fn ($g) => count($g['columnas']) === 1 && $g['columnas'][0]['profesional']->is($this->ana))
            ->call('seleccionar', $ajeno->id)
            ->assertDontSee('Turno elegido');
    });

    test('avisa cuántos cancelados quedaron fuera de las columnas', function () {
        turnoColumnas($this->ana, '2026-12-07 10:00')->cancelar(Turno::CANCELADO_POR_CLIENTE);

        Livewire::actingAs($this->admin)->test(Agenda::class)->call('cambiarVista', Agenda::COLUMNAS)
            ->assertSee('Los turnos cancelados (1) no se muestran en las columnas');
    });
});
