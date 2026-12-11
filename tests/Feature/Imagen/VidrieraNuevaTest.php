<?php

use App\Livewire\ReservarTurno;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

// Sprint 7, HU2: vidriera nueva con portada, botón Reservar, tarjetas de servicios
// con link directo, profesionales con sus servicios, "Cómo llegar" y vista previa para compartir.

/** Servicio que hace un profesional activo (así se ofrece en la vidriera). */
function servicioDeVidriera(array $datos = [], ?Profesional $profesional = null): Servicio
{
    $servicio = Servicio::factory()->create($datos);
    ($profesional ?? Profesional::factory()->create())->servicios()->attach($servicio);

    return $servicio;
}

describe('portada', function () {
    test('muestra nombre, descripción y el botón Reservar', function () {
        Negocio::create(['nombre' => 'Peluquería Lola', 'descripcion' => 'Cortes y color en Palermo']);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['<h1', 'Peluquería Lola', 'Cortes y color en Palermo', 'Reservá tu turno online', 'Reservar turno'], false);
    });

    test('sin foto de portada usa un degradado con el color de marca', function () {
        Negocio::create(['nombre' => 'Lola']);

        $this->get('/')->assertSee('from-marca-600 to-marca-900', false)->assertDontSee('/uploads/portadas/');
    });

    test('con foto de portada la muestra de fondo', function () {
        Negocio::create(['nombre' => 'Lola'])->forceFill(['portada_path' => 'portadas/local.jpg'])->save();

        $this->get('/')->assertSee('/uploads/portadas/local.jpg');
    });

    test('dice si hoy abre y en qué horario', function () {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00')); // lunes
        Negocio::create(['nombre' => 'Lola']);
        HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '09:00', 'cierre' => '13:00']);
        HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '13:00']);

        $this->get('/')->assertSee('Hoy: 09:00 a 13:00');

        $this->travelTo(CarbonImmutable::parse('2026-12-13 10:00')); // domingo
        $this->get('/')->assertSee('Hoy: cerrado');
    });

    test('el admin y el profesional no ven el botón Reservar (no reservan como clientes)', function () {
        servicioDeVidriera(['nombre' => 'Corte']);

        $this->actingAs(User::factory()->admin()->create())->get('/')
            ->assertDontSee(route('reservar'))->assertSee('Ir a mi cuenta');
    });
});

describe('tarjetas de servicios', function () {
    test('cada servicio tiene su botón Reservar con link directo', function () {
        $corte = servicioDeVidriera(['nombre' => 'Corte', 'duracion_minutos' => 45, 'precio' => 8000]);

        $this->get('/')->assertSee(route('reservar', ['servicio' => $corte->id]))
            ->assertSeeInOrder(['Corte', '45 min', '$ 8.000', 'Reservar']);
    });

    test('el link directo abre la reserva con el servicio ya elegido', function () {
        Negocio::create(['nombre' => 'Lola']);
        $corte = servicioDeVidriera(['nombre' => 'Corte']);

        $this->actingAs(User::factory()->create());

        Livewire::withQueryParams(['servicio' => $corte->id])
            ->test(ReservarTurno::class)
            ->assertSet('servicioId', $corte->id);
    });

    test('un servicio que no se ofrece se ignora y la reserva empieza de cero', function () {
        Negocio::create(['nombre' => 'Lola']);
        $inactivo = Servicio::factory()->inactivo()->create();

        $this->actingAs(User::factory()->create());

        Livewire::withQueryParams(['servicio' => $inactivo->id])
            ->test(ReservarTurno::class)
            ->assertSet('servicioId', null);

        Livewire::withQueryParams(['servicio' => 'cualquier-cosa'])
            ->test(ReservarTurno::class)
            ->assertSet('servicioId', null);
    });

    test('un visitante que toca Reservar va al login y vuelve al servicio elegido', function () {
        $corte = servicioDeVidriera(['nombre' => 'Corte']);
        $cliente = User::factory()->create();

        $this->get(route('reservar', ['servicio' => $corte->id]))->assertRedirect('/login');

        $this->post('/login', ['email' => $cliente->email, 'password' => 'password'])
            ->assertRedirect(route('reservar', ['servicio' => $corte->id]));
    });
});

describe('profesionales, contacto y compartir', function () {
    test('cada profesional muestra los servicios que hace', function () {
        $ana = Profesional::factory()->create();
        $ana->user->update(['name' => 'Ana']);
        servicioDeVidriera(['nombre' => 'Corte'], $ana);
        servicioDeVidriera(['nombre' => 'Color'], $ana);
        $ana->servicios()->attach(Servicio::factory()->inactivo()->create(['nombre' => 'Barba vieja']));

        $this->get('/')->assertSee('Corte y Color')->assertDontSee('Barba vieja');
    });

    test('con dirección muestra "Cómo llegar" a Google Maps', function () {
        Negocio::create(['nombre' => 'Lola', 'direccion' => 'Av. Santa Fe 1234, CABA']);

        $this->get('/')->assertSee('Cómo llegar')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Av.%20Santa%20Fe%201234%2C%20CABA', false);
    });

    test('sin dirección no hay "Cómo llegar"', function () {
        Negocio::create(['nombre' => 'Lola']);

        expect(Negocio::first()->comoLlegarUrl())->toBeNull();
        $this->get('/')->assertDontSee('Cómo llegar');
    });

    test('tiene la vista previa para compartir el link (Open Graph)', function () {
        Negocio::create(['nombre' => 'Peluquería Lola', 'descripcion' => 'Cortes y color'])
            ->forceFill(['portada_path' => 'portadas/local.jpg'])->save();

        $this->get('/')
            ->assertSee('<meta property="og:title" content="Peluquería Lola · Reservá tu turno">', false)
            ->assertSee('<meta property="og:description" content="Cortes y color">', false)
            ->assertSee('<meta property="og:image" content="'.url('/uploads/portadas/local.jpg').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    });

    test('sin portada la vista previa usa el ícono de la app', function () {
        Negocio::create(['nombre' => 'Lola']);

        $this->get('/')->assertSee('<meta property="og:image" content="'.url('/icons/icon-512.png').'">', false);
    });

    test('las pantallas privadas no llevan la vista previa', function () {
        $this->get('/login')->assertDontSee('og:title');
    });
});
