<?php

use App\Livewire\ReservarTurno;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 3, HU3: el cliente reserva un turno desde el celular.
// "Ahora" es el lunes 7/12/2026 a las 08:00. Se atiende de lunes a viernes de 9 a 12.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60, 'dias_maximos' => 7]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '12:00']);
    }

    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60, 'precio' => 8000]);
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->ana->servicios()->attach($this->corte);
    $this->cliente = User::factory()->create();
});

function reglaReserva(array $cambios): void
{
    Negocio::query()->update($cambios);
    Once::flush();
}

describe('acceso', function () {
    test('un visitante va al login y, al ingresar, vuelve a la reserva', function () {
        $this->get('/reservar')->assertRedirect('/login');

        $this->post('/login', ['email' => $this->cliente->email, 'password' => 'password'])
            ->assertRedirect('/reservar');
    });

    test('al crear cuenta desde la reserva, vuelve a la reserva', function () {
        $this->get('/reservar');

        $this->post('/register', [
            'name' => 'Nueva', 'email' => 'nueva@test.com', 'telefono' => '11 2345 6789',
            'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123',
        ])->assertRedirect('/reservar');
    });

    test('hace falta el email verificado', function () {
        $this->actingAs(User::factory()->unverified()->create())->get('/reservar')
            ->assertRedirect(route('verification.notice'));
    });

    test('el cliente ve la pantalla', function () {
        $this->actingAs($this->cliente)->get('/reservar')
            ->assertOk()
            ->assertSeeLivewire(ReservarTurno::class)
            ->assertSee('Paso 1 de 5')
            ->assertSee('Corte');
    });

    test('admin y profesional no reservan', function (string $rol) {
        $usuario = $rol === 'admin' ? User::factory()->admin()->create() : User::factory()->profesional()->create();

        $this->actingAs($usuario)->get('/reservar')->assertForbidden();
    })->with(['admin', 'profesional']);

    test('la vidriera muestra "Reservar turno" a visitantes y clientes, no al admin', function () {
        $this->get('/')->assertSee('Reservar turno')->assertSee('Ya tengo cuenta');
        $this->actingAs($this->cliente)->get('/')->assertSee('Reservar turno');
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertDontSee('Reservar turno');
    });

    test('el login ofrece crear una cuenta', function () {
        $this->get('/login')->assertSee('¿No tenés cuenta?');
    });
});

test('reserva completa: servicio, profesional, día, hora y confirmar', function () {
    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->assertSee('Paso 2 de 5')
        ->assertSee('Cualquiera')
        ->assertSee('Ana')
        ->call('elegirProfesional', (string) $this->ana->id)
        ->assertSee('Paso 3 de 5')
        ->assertSee('7/12')
        ->call('elegirDia', '2026-12-08')
        ->assertSee('Paso 4 de 5')
        ->assertSee(['09:00', '10:00', '11:00'])
        ->call('elegirHora', '10:00')
        ->assertSee('Paso 5 de 5')
        ->assertSee('$ 8.000')
        ->call('confirmar')
        ->assertSee('¡Turno reservado!')
        ->assertSee('Martes 8/12 a las 10:00')
        ->assertSee('Ver mis turnos');

    $turno = Turno::sole();
    expect($turno->cliente_id)->toBe($this->cliente->id)
        ->and($turno->profesional_id)->toBe($this->ana->id)
        ->and($turno->estado)->toBe(Turno::CONFIRMADO);
});

test('con "Cualquiera" el sistema asigna el profesional', function () {
    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->call('elegirProfesional', 'cualquiera')
        ->call('elegirDia', '2026-12-08')
        ->call('elegirHora', '09:00')
        ->call('confirmar')
        ->assertSee('¡Turno reservado!');

    expect(Turno::sole()->profesional_id)->toBe($this->ana->id);
});

test('volver atrás borra solo la última elección', function () {
    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->call('elegirProfesional', (string) $this->ana->id)
        ->call('elegirDia', '2026-12-08')
        ->call('volver')
        ->assertSet('fecha', null)
        ->assertSet('profesional', (string) $this->ana->id)
        ->assertSee('Paso 3 de 5')
        ->call('volver')
        ->call('volver')
        ->assertSet('servicioId', null)
        ->assertSee('Paso 1 de 5');
});

test('no muestra horarios ocupados ni días sin horarios libres', function () {
    Turno::factory()->for($this->ana)->el('2026-12-08 09:00', 60)->create();
    Turno::factory()->for($this->ana)->el('2026-12-08 10:00', 60)->create();
    Turno::factory()->for($this->ana)->el('2026-12-08 11:00', 60)->create();

    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->call('elegirProfesional', (string) $this->ana->id)
        ->assertDontSee('8/12')
        ->assertSee('9/12')
        ->call('elegirDia', '2026-12-08')
        ->assertSet('fecha', null); // día sin lugar: no se puede elegir
});

test('si el horario se ocupó mientras elegía, avisa y pide otro', function () {
    $pantalla = Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->call('elegirProfesional', (string) $this->ana->id)
        ->call('elegirDia', '2026-12-08')
        ->call('elegirHora', '10:00');

    // Otro cliente lo reserva antes.
    Turno::factory()->for($this->ana)->el('2026-12-08 10:00', 60)->create();

    $pantalla->call('confirmar')
        ->assertSee('Ese horario se acaba de ocupar')
        ->assertSet('hora', null)
        ->assertSee('Paso 4 de 5')
        ->assertDontSee('10:00');

    expect(Turno::count())->toBe(1);
});

test('no acepta elecciones que no se ofrecen', function () {
    $inactivo = Servicio::factory()->inactivo()->create();
    $otro = Profesional::factory()->create();

    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $inactivo->id)
        ->assertSet('servicioId', null)
        ->call('elegirServicio', $this->corte->id)
        ->call('elegirProfesional', (string) $otro->id)
        ->assertSet('profesional', null)
        ->call('elegirProfesional', (string) $this->ana->id)
        ->call('elegirDia', '2026-12-12') // sábado: cerrado
        ->assertSet('fecha', null)
        ->call('elegirDia', '2026-12-08')
        ->call('elegirHora', '10:30') // fuera de la grilla
        ->assertSet('hora', null);
});

test('si la regla es "siempre elige", no aparece "Cualquiera"', function () {
    reglaReserva(['eleccion_profesional' => Negocio::SOLO_ELEGIR]);

    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->assertDontSee('Cualquiera')
        ->call('elegirProfesional', 'cualquiera')
        ->assertSet('profesional', null);
});

test('si la regla es "lo asigna el sistema", se salta el paso del profesional', function () {
    reglaReserva(['eleccion_profesional' => Negocio::SOLO_CUALQUIERA]);

    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->assertSet('profesional', 'cualquiera')
        ->assertSee('Paso 3 de 5')
        ->assertSee('Lo asigna el negocio')
        ->call('volver')
        ->assertSee('Paso 1 de 5');
});

test('con confirmación manual queda como pedido pendiente', function () {
    reglaReserva(['confirmacion' => Negocio::CONFIRMACION_MANUAL]);

    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->call('elegirServicio', $this->corte->id)
        ->call('elegirProfesional', (string) $this->ana->id)
        ->call('elegirDia', '2026-12-08')
        ->call('elegirHora', '09:00')
        ->assertSee('El negocio va a confirmar tu turno')
        ->call('confirmar')
        ->assertSee('Pedido de turno enviado');

    expect(Turno::sole()->estado)->toBe(Turno::PENDIENTE);
});

test('si llegó al tope de turnos, se lo avisa y no puede reservar', function () {
    reglaReserva(['turnos_futuros_maximo' => 1]);
    Turno::factory()->for($this->cliente, 'cliente')->el('2026-12-09 09:00')->create();

    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->assertSee('Ya tenés 1 turno reservado, que es el máximo')
        ->assertDontSee('Paso 1 de 5');
});

test('sin servicios ofrecidos, avisa', function () {
    $this->corte->update(['activo' => false]);

    Livewire::actingAs($this->cliente)
        ->test(ReservarTurno::class)
        ->assertSee('Todavía no hay servicios para reservar online');
});
