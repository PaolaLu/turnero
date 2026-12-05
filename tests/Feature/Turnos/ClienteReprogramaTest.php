<?php

use App\Livewire\Admin\ReglasReserva;
use App\Livewire\MisTurnos;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\AvisoAlNegocio;
use App\Notifications\TurnoActualizado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// Sprint 5, HU5: el cliente cambia el día u hora de su turno desde "Mis turnos".
// Mismo plazo que para cancelar (24 h) y hasta 2 cambios por turno (regla configurable).
// "Ahora" es el lunes 7/12/2026 a las 08:00. El negocio atiende de lunes a viernes de 9 a 13.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Notification::fake();

    $this->negocio = Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '13:00']);
    }

    $this->servicio = Servicio::factory()->create(['duracion_minutos' => 60]);
    $this->ana = Profesional::factory()->for(User::factory()->profesional()->state(['name' => 'Ana']))->create();
    $this->ana->servicios()->attach($this->servicio);
    $this->carla = User::factory()->create(['name' => 'Carla']);
    $this->turno = Turno::factory()->for($this->ana)->for($this->servicio)->for($this->carla, 'cliente')
        ->el('2026-12-10 10:00', 60)->create();
});

function pantallaMisTurnos()
{
    return Livewire::actingAs(test()->carla)->test(MisTurnos::class);
}

/** Abre el cambio, elige día y hora y confirma. */
function cambiarA(string $fecha, string $hora)
{
    return pantallaMisTurnos()
        ->call('abrirCambio', test()->turno->id)
        ->set('nuevaFecha', $fecha)
        ->call('elegirHora', $hora)
        ->call('confirmarCambio');
}

test('el cliente cambia el día u hora, se cuenta el cambio y se avisa a los dos', function () {
    cambiarA('2026-12-11', '11:00')
        ->assertSet('cambiandoId', null)
        ->assertSee('Listo, tu turno ahora es el Viernes 11/12 a las 11:00');

    $turno = $this->turno->fresh();
    expect($turno->inicio->format('Y-m-d H:i'))->toBe('2026-12-11 11:00')
        ->and($turno->profesional_id)->toBe($this->ana->id)
        ->and($turno->reprogramado_por)->toBe(Turno::CANCELADO_POR_CLIENTE)
        ->and($turno->reprogramaciones_cliente)->toBe(1)
        ->and($turno->estaConfirmado())->toBeTrue();

    Notification::assertSentTo($this->carla, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::REPROGRAMADO);
    Notification::assertSentTo($this->ana->user, AvisoAlNegocio::class, fn ($n) => $n->tipo === AvisoAlNegocio::REPROGRAMADO_POR_CLIENTE);
});

test('el panel muestra horarios libres del mismo profesional y cuántos cambios quedan', function () {
    Turno::factory()->for($this->ana)->el('2026-12-11 09:00', 60)->create();

    $pantalla = pantallaMisTurnos()
        ->assertSee('Cambiar día u hora')
        ->call('abrirCambio', $this->turno->id)
        ->set('nuevaFecha', '2026-12-11')
        ->assertSee('Elegí el nuevo día y hora con Ana')
        ->assertSee('Podés cambiar este turno 2 veces más.');

    expect($pantalla->viewData('cambio')['horas']->all())->toBe(['10:00', '11:00', '12:00']);
});

test('no ofrece horarios dentro del plazo de 24 horas ni el mismo horario', function () {
    $pantalla = pantallaMisTurnos()->call('abrirCambio', $this->turno->id)->set('nuevaFecha', '2026-12-08');

    // Ahora es lunes 8:00: el martes antes de las 8:00 queda adentro del plazo (no hay), 9:00 en adelante sí.
    expect($pantalla->viewData('cambio')['horas']->all())->toBe(['09:00', '10:00', '11:00', '12:00']);

    $pantalla->set('nuevaFecha', '2026-12-10');
    expect($pantalla->viewData('cambio')['horas']->all())->not->toContain('10:00');
});

test('después de los cambios permitidos ya no puede, y el último lo avisa', function () {
    $this->negocio->update(['reprogramaciones_cliente' => 1]);

    pantallaMisTurnos()->call('abrirCambio', $this->turno->id)
        ->assertSee('Es el último cambio que podés hacer en este turno.');

    cambiarA('2026-12-11', '11:00')->assertDontSee('Cambiar día u hora');

    pantallaMisTurnos()->call('abrirCambio', $this->turno->id)
        ->assertSee('Ese turno ya no se puede cambiar desde acá');
});

test('si el negocio no lo permite, no aparece el botón', function () {
    $this->negocio->update(['reprogramaciones_cliente' => 0]);

    pantallaMisTurnos()->assertDontSee('Cambiar día u hora')->assertSee('Cancelar turno');
});

test('sin límite, puede cambiar muchas veces', function () {
    $this->negocio->update(['reprogramaciones_cliente' => Negocio::REPROGRAMACIONES_SIN_LIMITE]);
    $this->turno->update(['reprogramaciones_cliente' => 10]);

    pantallaMisTurnos()->call('abrirCambio', $this->turno->id)
        ->assertSee('Podés cambiar este turno las veces que quieras.');
});

test('dentro del plazo de 24 horas no puede cambiar', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 12:00'));

    pantallaMisTurnos()->assertDontSee('Cambiar día u hora')
        ->call('abrirCambio', $this->turno->id)
        ->assertSee('Ese turno ya no se puede cambiar desde acá');
});

test('con confirmación manual queda pendiente y el admin recibe el pedido para aprobar', function () {
    $this->negocio->update(['confirmacion' => Negocio::CONFIRMACION_MANUAL]);
    $admin = User::factory()->admin()->create();

    cambiarA('2026-12-11', '11:00')->assertSee('El negocio lo tiene que confirmar');

    expect($this->turno->fresh()->estaPendiente())->toBeTrue();
    Notification::assertSentTo($admin, AvisoAlNegocio::class, fn ($n) => $n->tipo === AvisoAlNegocio::PARA_APROBAR);
});

test('no puede cambiar turnos de otro cliente', function () {
    $ajeno = Turno::factory()->for($this->ana)->for($this->servicio)->el('2026-12-10 12:00', 60)->create();

    pantallaMisTurnos()->call('abrirCambio', $ajeno->id)->assertSet('cambiandoId', null);
    expect($ajeno->fresh()->reprogramaciones_cliente)->toBe(0);
});

test('los emails dicen que lo cambió el cliente', function () {
    cambiarA('2026-12-11', '11:00');
    $turno = $this->turno->fresh();

    $alCliente = (new TurnoActualizado($turno, TurnoActualizado::REPROGRAMADO))->toMail($this->carla);
    expect($alCliente->subject)->toBe('Cambiaste tu turno: ahora es el Viernes 11/12 a las 11:00');

    $alNegocio = (new AvisoAlNegocio($turno, AvisoAlNegocio::REPROGRAMADO_POR_CLIENTE))->toMail($this->ana->user);
    expect($alNegocio->subject)->toBe('Turno cambiado por el cliente: ahora es el Viernes 11/12 a las 11:00')
        ->and(implode(' ', $alNegocio->introLines))->toContain('**Antes era:** Jueves 10/12 a las 10:00');
});

test('el admin configura la regla en Reglas de reserva', function () {
    Livewire::actingAs(User::factory()->admin()->create())->test(ReglasReserva::class)
        ->assertSet('reprogramaciones_cliente', 2)
        ->assertSee('Cambios de día u hora por el cliente')
        ->set('reprogramaciones_cliente', 3)->call('guardar')->assertHasNoErrors()
        ->set('reprogramaciones_cliente', 7)->call('guardar')->assertHasErrors('reprogramaciones_cliente');

    expect(Negocio::query()->first()->reprogramaciones_cliente)->toBe(3);
});
