<?php

use App\Livewire\Agenda;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

// Sprint 3, HU5: agenda del admin (todos) y del profesional (solo los suyos).
// "Ahora" es el lunes 7/12/2026 a las 08:00.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Negocio::create(['nombre' => 'Lola']);

    $this->admin = User::factory()->admin()->create();
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->beto = Profesional::factory()->create();
    $this->beto->user->update(['name' => 'Beto']);
    $this->corte = Servicio::factory()->create(['nombre' => 'Corte']);
    $this->carla = User::factory()->create(['name' => 'Carla', 'email' => 'carla@test.com']);
});

function turnoAgenda(Profesional $profesional, string $inicio, array $datos = []): Turno
{
    return Turno::factory()->for($profesional)->for(Servicio::first())
        ->for(User::firstWhere('email', 'carla@test.com'), 'cliente')
        ->el($inicio)->create($datos);
}

describe('acceso', function () {
    test('admin y profesional entran; el cliente y los visitantes no', function () {
        $this->actingAs($this->admin)->get('/agenda')->assertOk()->assertSeeLivewire(Agenda::class);
        $this->actingAs($this->ana->user)->get('/agenda')->assertOk();
        $this->actingAs($this->carla)->get('/agenda')->assertForbidden();
        auth()->logout();
        $this->get('/agenda')->assertRedirect('/login');
    });
});

test('muestra hoy por defecto, ordenado por hora, con cliente y servicio', function () {
    turnoAgenda($this->ana, '2026-12-07 11:00');
    turnoAgenda($this->beto, '2026-12-07 09:30');
    turnoAgenda($this->ana, '2026-12-08 10:00');

    Livewire::actingAs($this->admin)->test(Agenda::class)
        ->assertSet('fecha', '2026-12-07')
        ->assertSee('Lunes 7/12')
        ->assertSee('Hoy')
        ->assertSeeInOrder(['09:30 a 10:00', 'con Beto', '11:00 a 11:30', 'con Ana'])
        ->assertSee('Carla')
        ->assertSee('carla@test.com')
        ->assertDontSee('10:00 a 10:30');
});

test('las flechas cambian de día y "Ir a hoy" vuelve', function () {
    turnoAgenda($this->ana, '2026-12-08 10:00');

    Livewire::actingAs($this->admin)->test(Agenda::class)
        ->call('diaSiguiente')
        ->assertSet('fecha', '2026-12-08')
        ->assertSee('Martes 8/12')
        ->assertSee('10:00 a 10:30')
        ->call('diaAnterior')
        ->call('diaAnterior')
        ->assertSee('Domingo 6/12')
        ->assertSee('No hay turnos este día')
        ->call('hoy')
        ->assertSet('fecha', '2026-12-07')
        ->call('irA', '2026-12-08')
        ->assertSet('fecha', '2026-12-08')
        ->call('irA', 'cualquier-cosa')
        ->assertSet('fecha', '2026-12-08');
});

test('el admin filtra por profesional', function () {
    turnoAgenda($this->ana, '2026-12-07 11:00');
    turnoAgenda($this->beto, '2026-12-07 09:30');

    Livewire::actingAs($this->admin)->test(Agenda::class)
        ->set('profesionalId', (string) $this->ana->id)
        ->assertSee('11:00 a 11:30')
        ->assertDontSee('09:30 a 10:00');
});

test('el profesional ve solo sus turnos y no tiene botones', function () {
    turnoAgenda($this->ana, '2026-12-07 11:00');
    turnoAgenda($this->beto, '2026-12-07 09:30');

    Livewire::actingAs($this->ana->user)->test(Agenda::class)
        ->assertSee('11:00 a 11:30')
        ->assertDontSee('09:30 a 10:00')
        ->assertDontSee('Cancelar turno')
        ->assertDontSee('Profesional'); // sin filtro
});

test('el profesional no puede cancelar ni aprobar aunque mande la acción', function () {
    $turno = turnoAgenda($this->ana, '2026-12-07 11:00', ['estado' => Turno::PENDIENTE]);

    Livewire::actingAs($this->ana->user)->test(Agenda::class)
        ->call('cancelar', $turno->id)
        ->call('aprobar', $turno->id)
        ->call('rechazar', $turno->id);

    expect($turno->fresh()->estado)->toBe(Turno::PENDIENTE);
});

test('el admin cancela cualquier turno, sin plazo', function () {
    $turno = turnoAgenda($this->ana, '2026-12-07 09:00'); // falta 1 hora

    Livewire::actingAs($this->admin)->test(Agenda::class)
        ->call('cancelar', $turno->id)
        ->assertSee('Turno cancelado')
        ->assertSee('Cancelado por el negocio');

    expect($turno->fresh()->estaCancelado())->toBeTrue()
        ->and($turno->fresh()->cancelado_por)->toBe(Turno::CANCELADO_POR_NEGOCIO);
});

test('el admin ve los pendientes de cualquier día y los aprueba o rechaza', function () {
    $uno = turnoAgenda($this->ana, '2026-12-09 10:00', ['estado' => Turno::PENDIENTE]);
    $dos = turnoAgenda($this->beto, '2026-12-10 10:00', ['estado' => Turno::PENDIENTE]);

    Livewire::actingAs($this->admin)->test(Agenda::class)
        ->assertSee('Pendientes de aprobar (2)')
        ->call('aprobar', $uno->id)
        ->assertSee('Turno aprobado')
        ->assertSee('Pendientes de aprobar (1)')
        ->call('rechazar', $dos->id)
        ->assertSee('Turno rechazado')
        ->assertDontSee('Pendientes de aprobar');

    expect($uno->fresh()->estaConfirmado())->toBeTrue()
        ->and($dos->fresh()->estaCancelado())->toBeTrue()
        ->and($dos->fresh()->cancelado_por)->toBe(Turno::CANCELADO_POR_NEGOCIO);
});

test('un turno cancelado se ve atenuado y dice quién lo canceló', function () {
    turnoAgenda($this->ana, '2026-12-07 11:00', ['estado' => Turno::CANCELADO, 'cancelado_por' => Turno::CANCELADO_POR_CLIENTE]);

    Livewire::actingAs($this->admin)->test(Agenda::class)
        ->assertSee('Cancelado por el cliente');
});

test('una fecha inválida en la URL muestra hoy', function () {
    $this->actingAs($this->admin)->get('/agenda?dia=31-31-2026')->assertOk()->assertSee('Lunes 7/12');
    $this->actingAs($this->admin)->get('/agenda?dia=2026-12-08')->assertOk()->assertSee('Martes 8/12');
});
