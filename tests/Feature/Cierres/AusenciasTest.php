<?php

use App\Livewire\Agenda;
use App\Livewire\Ausencias;
use App\Models\Bloqueo;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use App\Services\Disponibilidad;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

// Sprint 5, HU2: ausencias del profesional. Las carga el admin o el propio profesional.
// "Ahora" es el lunes 7/12/2026 a las 08:00.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
});

/** Profesional con su usuario y nombre. */
function profesionalLlamado(string $nombre): Profesional
{
    return Profesional::factory()->for(User::factory()->profesional()->state(['name' => $nombre]))->create();
}

describe('acceso', function () {
    test('admin y profesional ven "Ausencias" en el menú; el cliente no puede entrar', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/ausencias')
            ->assertOk()->assertSee(route('ausencias'))->assertSeeLivewire(Ausencias::class);

        $this->actingAs(profesionalLlamado('Ana')->user)->get('/ausencias')
            ->assertOk()->assertSee('Tus vacaciones');

        $this->actingAs(User::factory()->create())->get('/ausencias')->assertForbidden();
    });

    test('sin sesión manda a ingresar', function () {
        $this->get('/ausencias')->assertRedirect('/login');
    });
});

describe('el profesional', function () {
    test('carga su propia ausencia', function () {
        $ana = profesionalLlamado('Ana');

        Livewire::actingAs($ana->user)->test(Ausencias::class)
            ->call('nuevo')
            ->set('tipo', 'dias')
            ->set('fechaDesde', '2026-12-14')
            ->set('fechaHasta', '2026-12-18')
            ->set('motivo', 'Vacaciones')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('Del Lunes 14/12 al Viernes 18/12');

        expect(Bloqueo::sole()->profesional_id)->toBe($ana->id);
    });

    test('no puede elegir otro profesional aunque lo mande a mano', function () {
        $ana = profesionalLlamado('Ana');
        $beto = profesionalLlamado('Beto');

        Livewire::actingAs($ana->user)->test(Ausencias::class)
            ->call('nuevo')->set('profesionalId', (string) $beto->id)->call('guardar');

        expect(Bloqueo::sole()->profesional_id)->toBe($ana->id);
    });

    test('no ve ni toca las ausencias de otros ni los cierres del negocio', function () {
        $ana = profesionalLlamado('Ana');
        $deBeto = Bloqueo::create(['profesional_id' => profesionalLlamado('Beto')->id,
            'fecha_desde' => '2026-12-10', 'fecha_hasta' => '2026-12-10', 'motivo' => 'Dentista de Beto']);
        Bloqueo::create(['fecha_desde' => '2026-12-25', 'fecha_hasta' => '2026-12-25', 'motivo' => 'Navidad']);

        $pantalla = Livewire::actingAs($ana->user)->test(Ausencias::class)
            ->assertSee('No hay ausencias cargadas')
            ->assertDontSee('Dentista de Beto')
            ->assertDontSee('Navidad');

        expect(fn () => $pantalla->call('eliminar', $deBeto->id))->toThrow(ModelNotFoundException::class);
    });
});

describe('el admin', function () {
    test('carga una ausencia eligiendo el profesional y la ve con su nombre', function () {
        $beto = profesionalLlamado('Beto');

        Livewire::actingAs(User::factory()->admin()->create())->test(Ausencias::class)
            ->call('nuevo')
            ->set('profesionalId', (string) $beto->id)
            ->set('tipo', 'horas')
            ->set('fechaDesde', '2026-12-09')
            ->set('horaDesde', '14:00')
            ->set('horaHasta', '16:00')
            ->set('motivo', 'Turno médico')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('Beto')->assertSee('Miércoles 9/12 de 14:00 a 16:00')->assertSee('Turno médico');

        expect(Bloqueo::sole()->profesional_id)->toBe($beto->id);
    });

    test('tiene que elegir un profesional activo', function (string $cual) {
        $id = match ($cual) {
            'ninguno' => '',
            'inactivo' => (string) Profesional::factory()->inactivo()->create()->id,
            'inventado' => '9999',
        };

        Livewire::actingAs(User::factory()->admin()->create())->test(Ausencias::class)
            ->call('nuevo')->set('profesionalId', $id)->call('guardar')
            ->assertHasErrors('profesionalId');

        expect(Bloqueo::count())->toBe(0);
    })->with(['ninguno', 'inactivo', 'inventado']);

    test('edita y elimina ausencias de cualquiera, pero no cierres del negocio', function () {
        $beto = profesionalLlamado('Beto');
        $ausencia = Bloqueo::create(['profesional_id' => $beto->id, 'fecha_desde' => '2026-12-10', 'fecha_hasta' => '2026-12-10']);
        $navidad = Bloqueo::create(['fecha_desde' => '2026-12-25', 'fecha_hasta' => '2026-12-25', 'motivo' => 'Navidad']);

        $pantalla = Livewire::actingAs(User::factory()->admin()->create())->test(Ausencias::class)
            ->assertDontSee('Navidad')
            ->call('editar', $ausencia->id)
            ->assertSet('profesionalId', (string) $beto->id)
            ->set('motivo', 'Capacitación')
            ->call('guardar')
            ->assertHasNoErrors();

        expect($ausencia->fresh()->motivo)->toBe('Capacitación');

        $pantalla->call('eliminar', $ausencia->id);
        expect(Bloqueo::count())->toBe(1);

        expect(fn () => $pantalla->call('eliminar', $navidad->id))->toThrow(ModelNotFoundException::class);
    });
});

describe('reserva y agenda', function () {
    beforeEach(function () {
        Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60]);
        HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '09:00', 'cierre' => '13:00']);
        $this->servicio = Servicio::factory()->create(['duracion_minutos' => 60]);
        $this->ana = profesionalLlamado('Ana');
        $this->beto = profesionalLlamado('Beto');
        $this->ana->servicios()->attach($this->servicio);
        $this->beto->servicios()->attach($this->servicio);
    });

    test('la ausencia bloquea solo a ese profesional; con "Cualquiera" se ofrece el otro', function () {
        Bloqueo::create(['profesional_id' => $this->ana->id, 'fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07']);
        $lunes = CarbonImmutable::parse('2026-12-07');
        $disponibilidad = new Disponibilidad;

        expect($disponibilidad->horariosLibres($this->servicio, $this->ana, $lunes))->toBeEmpty()
            ->and($disponibilidad->horariosLibres($this->servicio, $this->beto, $lunes))->toHaveCount(4);

        $cualquiera = $disponibilidad->horariosLibresCualquiera($this->servicio, $lunes);
        expect($cualquiera)->toHaveCount(4)
            ->and($cualquiera->every(fn ($h) => $h['profesionales']->pluck('id')->all() === [$this->beto->id]))->toBeTrue()
            ->and($disponibilidad->elegirProfesional($this->servicio, $lunes->setTime(10, 0))->id)->toBe($this->beto->id);
    });

    test('la Agenda avisa cierres y ausencias del día', function () {
        Bloqueo::create(['profesional_id' => $this->ana->id, 'fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07',
            'hora_desde' => '14:00', 'hora_hasta' => '18:00', 'motivo' => 'Dentista']);
        Bloqueo::create(['profesional_id' => $this->beto->id, 'fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-11', 'motivo' => 'Vacaciones']);
        Bloqueo::create(['fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07', 'hora_desde' => '19:00', 'hora_hasta' => '20:00', 'motivo' => 'Inventario']);

        // Admin: ve todo, primero el cierre del negocio.
        Livewire::actingAs(User::factory()->admin()->create())->test(Agenda::class)
            ->assertSeeInOrder(['Negocio cerrado', 'de 19:00 a 20:00', 'Inventario', 'no atiende'])
            ->assertSee('Ana no atiende')->assertSee('de 14:00 a 18:00')->assertSee('Dentista')
            ->assertSee('Beto no atiende')->assertSee('todo el día')->assertSee('Vacaciones');

        // Ana: el cierre y lo suyo, no lo de Beto.
        Livewire::actingAs($this->ana->user)->test(Agenda::class)
            ->assertSee('Negocio cerrado')
            ->assertSee('No atendés')->assertSee('Dentista')
            ->assertDontSee('Vacaciones');

        // Otro día sin bloqueos: no hay aviso.
        Livewire::actingAs($this->ana->user)->test(Agenda::class)->call('diaSiguiente')
            ->assertDontSee('No atendés')->assertDontSee('Negocio cerrado');
    });
});
