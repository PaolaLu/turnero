<?php

use App\Livewire\Agenda;
use App\Livewire\ReservarTurno;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

// Sprint 4, HU1: el negocio tiene el teléfono del cliente para contactarlo.

describe('registro', function () {
    test('el formulario pide el teléfono', function () {
        $this->get('/register')->assertOk()->assertSee('Teléfono celular');
    });

    test('se guarda el teléfono al registrarse', function () {
        $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'telefono' => '11 2345-6789',
            'password' => 'password', 'password_confirmation' => 'password',
        ]);

        expect(User::firstWhere('email', 'ana@example.com')->telefono)->toBe('11 2345-6789');
    });

    test('el teléfono es obligatorio, con el error en español', function () {
        $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['telefono' => 'El teléfono es obligatorio.']);

        expect(User::count())->toBe(0);
    });

    test('rechaza teléfonos con letras, muy cortos o muy largos', function (string $telefono) {
        $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'telefono' => $telefono,
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('telefono');
    })->with(['abc12345678', '1234567', '1234567890123456789012', '11-2345-678a']);

    test('acepta formatos comunes', function (string $telefono) {
        $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'telefono' => $telefono,
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasNoErrors();
    })->with(['1123456789', '11 2345 6789', '351-234-5678', '+54 9 11 2345 6789']);
});

describe('perfil', function () {
    test('el cliente ve y cambia su teléfono', function () {
        $cliente = User::factory()->create(['telefono' => '11 1111 1111']);

        $this->actingAs($cliente)->get('/profile')->assertSee('11 1111 1111');

        $this->actingAs($cliente)->patch('/profile', [
            'name' => $cliente->name, 'email' => $cliente->email, 'telefono' => '11 2222 2222',
        ])->assertSessionHasNoErrors();

        expect($cliente->fresh()->telefono)->toBe('11 2222 2222');
    });

    test('el cliente no puede borrar su teléfono', function () {
        $cliente = User::factory()->create();

        $this->actingAs($cliente)->patch('/profile', [
            'name' => $cliente->name, 'email' => $cliente->email, 'telefono' => '',
        ])->assertSessionHasErrors('telefono');
    });

    test('para el admin el teléfono es opcional', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/profile', [
            'name' => $admin->name, 'email' => $admin->email, 'telefono' => '',
        ])->assertSessionHasNoErrors();

        expect($admin->fresh()->telefono)->toBeNull();
    });
});

describe('reserva de un cliente sin teléfono', function () {
    beforeEach(function () {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
        Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60, 'dias_maximos' => 7]);
        HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '12:00']);
        $this->corte = Servicio::factory()->create(['duracion_minutos' => 60]);
        $this->ana = Profesional::factory()->create();
        $this->ana->servicios()->attach($this->corte);
    });

    function hastaConfirmar(User $cliente)
    {
        return Livewire::actingAs($cliente)->test(ReservarTurno::class)
            ->call('elegirServicio', test()->corte->id)
            ->call('elegirProfesional', (string) test()->ana->id)
            ->call('elegirDia', '2026-12-08')
            ->call('elegirHora', '10:00');
    }

    test('se le pide el teléfono antes de confirmar y queda guardado', function () {
        $cliente = User::factory()->sinTelefono()->create();

        hastaConfirmar($cliente)
            ->assertSee('Tu teléfono celular')
            ->call('confirmar')
            ->assertHasErrors(['telefono' => 'required']);
        expect(Turno::count())->toBe(0);

        hastaConfirmar($cliente)
            ->set('telefono', '11 2345 6789')
            ->call('confirmar')
            ->assertSee('¡Turno reservado!');

        expect($cliente->fresh()->telefono)->toBe('11 2345 6789')
            ->and(Turno::count())->toBe(1);
    });

    test('a quien ya tiene teléfono no se le pide', function () {
        hastaConfirmar(User::factory()->create())
            ->assertDontSee('Tu teléfono celular')
            ->call('confirmar')
            ->assertSee('¡Turno reservado!');
    });
});

describe('agenda', function () {
    beforeEach(function () {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
        Negocio::create(['nombre' => 'Lola']);
        $this->admin = User::factory()->admin()->create();
        $this->ana = Profesional::factory()->create();
        $this->corte = Servicio::factory()->create();
    });

    test('muestra el teléfono con enlaces para llamar y WhatsApp', function () {
        $carla = User::factory()->create(['telefono' => '11 2345-6789']);
        Turno::factory()->for($this->ana)->for($this->corte)->for($carla, 'cliente')->el('2026-12-07 10:00')->create();

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSee('11 2345-6789')
            ->assertSee('href="tel:1123456789"', false)
            ->assertSee('href="https://wa.me/5491123456789"', false);
    });

    test('sin teléfono muestra el email como antes', function () {
        $diego = User::factory()->sinTelefono()->create(['email' => 'diego@test.com']);
        Turno::factory()->for($this->ana)->for($this->corte)->for($diego, 'cliente')->el('2026-12-07 10:00')->create();

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSee('diego@test.com')
            ->assertDontSee('wa.me');
    });
});

describe('enlaces', function () {
    test('arma el enlace de WhatsApp según cómo se cargó el número', function (?string $telefono, ?string $esperado) {
        expect((new User(['telefono' => $telefono]))->whatsappUrl())->toBe($esperado);
    })->with([
        'celular de CABA' => ['11 2345 6789', 'https://wa.me/5491123456789'],
        'con 0 adelante' => ['011 2345 6789', 'https://wa.me/5491123456789'],
        'con código de país' => ['+54 9 351 234 5678', 'https://wa.me/5493512345678'],
        'sin teléfono' => [null, null],
    ]);

    test('el enlace para llamar deja solo dígitos y el + inicial', function () {
        expect((new User(['telefono' => '+54 11 2345-6789']))->telefonoParaLlamar())->toBe('+541123456789');
    });
});

test('con letras muestra un solo error claro', function () {
    $this->post('/register', [
        'name' => 'Ana', 'email' => 'ana@example.com', 'telefono' => 'abc',
        'password' => 'password', 'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['telefono' => 'El teléfono solo puede tener números, espacios, guiones y un + al principio.']);

    expect(session('errors')->get('telefono'))->toHaveCount(1);
});
