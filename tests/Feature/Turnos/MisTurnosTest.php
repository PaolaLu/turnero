<?php

use App\Livewire\MisTurnos;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 3, HU4: el cliente ve y cancela sus turnos.
// "Ahora" es el lunes 7/12/2026 a las 08:00. Se cancela hasta 24 h antes (valor por defecto).

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Negocio::create(['nombre' => 'Lola', 'telefono' => '+54 11 5555-1234']);

    $this->cliente = User::factory()->create();
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->corte = Servicio::factory()->create(['nombre' => 'Corte']);
});

function turnoDe(User $cliente, string $inicio, array $estado = []): Turno
{
    $profesional = Profesional::first();

    return Turno::factory()->for($cliente, 'cliente')->for($profesional)->for(Servicio::first())
        ->el($inicio)->create($estado);
}

describe('acceso', function () {
    test('el cliente ve "Mis turnos" y el menú lo ofrece', function () {
        $this->actingAs($this->cliente)->get('/mis-turnos')
            ->assertOk()
            ->assertSeeLivewire(MisTurnos::class)
            ->assertSee('Mis turnos');
    });

    test('un visitante va al login; admin y profesional no entran', function () {
        $this->get('/mis-turnos')->assertRedirect('/login');
        $this->actingAs(User::factory()->admin()->create())->get('/mis-turnos')->assertForbidden();
        $this->actingAs(User::factory()->profesional()->create())->get('/mis-turnos')->assertForbidden();
    });
});

test('muestra próximos en orden y anteriores o cancelados aparte', function () {
    turnoDe($this->cliente, '2026-12-10 10:00');
    turnoDe($this->cliente, '2026-12-08 09:00');
    turnoDe($this->cliente, '2026-12-01 09:00');
    turnoDe($this->cliente, '2026-12-11 11:00', ['estado' => Turno::CANCELADO, 'cancelado_por' => Turno::CANCELADO_POR_NEGOCIO]);

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->assertSeeInOrder(['Próximos', 'Martes 8/12 a las 09:00', 'Jueves 10/12 a las 10:00', 'Anteriores y cancelados', 'Viernes 11/12', 'Cancelado por el negocio', 'Martes 1/12', 'Pasado'])
        ->assertSee('Corte con Ana');
});

test('un turno pendiente se marca "Falta confirmar"', function () {
    turnoDe($this->cliente, '2026-12-10 10:00', ['estado' => Turno::PENDIENTE]);

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)->assertSee('Falta confirmar');
});

test('nunca muestra turnos de otro cliente', function () {
    turnoDe(User::factory()->create(), '2026-12-10 10:00');

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->assertSee('No tenés turnos próximos')
        ->assertDontSee('10/12');
});

test('cancela un turno dentro del plazo y libera el horario', function () {
    $turno = turnoDe($this->cliente, '2026-12-10 10:00');

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->assertSee('Cancelar turno')
        ->call('cancelar', $turno->id)
        ->assertSee('Turno cancelado')
        ->assertSee('No tenés turnos próximos');

    $turno->refresh();
    expect($turno->estaCancelado())->toBeTrue()
        ->and($turno->cancelado_por)->toBe(Turno::CANCELADO_POR_CLIENTE)
        ->and($turno->cancelado_at)->not->toBeNull()
        ->and(Turno::activos()->count())->toBe(0);
});

test('fuera del plazo no puede cancelar y ve el teléfono del negocio', function () {
    // Mañana a las 07:00: faltan 23 h, menos que las 24 h del plazo.
    $turno = turnoDe($this->cliente, '2026-12-08 07:00');

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->assertDontSee('Cancelar turno')
        ->assertSee('Para cancelar o cambiar el turno, comunicate con el negocio')
        ->assertSee('+54 11 5555-1234')
        ->call('cancelar', $turno->id)
        ->assertSee('ya no se puede cancelar');

    expect($turno->fresh()->estaCancelado())->toBeFalse();
});

test('si la regla no deja cancelar al cliente, nunca puede', function () {
    Negocio::query()->update(['cliente_puede_cancelar' => false]);
    Once::flush();
    $turno = turnoDe($this->cliente, '2026-12-20 10:00');

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->assertDontSee('Cancelar turno')
        ->call('cancelar', $turno->id);

    expect($turno->fresh()->estaCancelado())->toBeFalse();
});

test('no puede cancelar el turno de otro cliente', function () {
    $ajeno = turnoDe(User::factory()->create(), '2026-12-20 10:00');

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->call('cancelar', $ajeno->id)
        ->assertSee('ya no se puede cancelar');

    expect($ajeno->fresh()->estaCancelado())->toBeFalse();
});

test('el plazo de cancelación se puede cambiar', function () {
    Negocio::query()->update(['horas_para_cancelar' => 2]);
    Once::flush();
    $turno = turnoDe($this->cliente, '2026-12-07 11:00'); // faltan 3 h

    Livewire::actingAs($this->cliente)->test(MisTurnos::class)
        ->call('cancelar', $turno->id)
        ->assertSee('Turno cancelado');
});
