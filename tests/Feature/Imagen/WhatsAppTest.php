<?php

use App\Livewire\Admin\ConfiguracionNegocio;
use App\Livewire\Agenda;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Support\WhatsApp;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

// Sprint 7, HU3: WhatsApp del negocio en la vidriera y mensajes listos desde la Agenda.
// Todo con links wa.me: gratis, sin API ni cuenta especial.

describe('armar el link', function () {
    test('convierte el número al formato de wa.me', function (?string $telefono, ?string $esperado) {
        expect(WhatsApp::numero($telefono))->toBe($esperado);
    })->with([
        'celular de CABA' => ['11 2345-6789', '5491123456789'],
        'con 0 adelante' => ['0351 234 5678', '5493512345678'],
        'de otro país, con +' => ['+598 99 123 456', '59899123456'],
        'vacío' => ['', null],
        'sin dígitos' => ['---', null],
        'sin número' => [null, null],
    ]);

    test('agrega el texto codificado para la URL', function () {
        expect(WhatsApp::url('11 2345-6789', 'Hola! ¿Hay turno?'))
            ->toBe('https://wa.me/5491123456789?text=Hola%21%20%C2%BFHay%20turno%3F')
            ->and(WhatsApp::url('11 2345-6789'))->toBe('https://wa.me/5491123456789')
            ->and(WhatsApp::url(null, 'Hola'))->toBeNull();
    });
});

describe('WhatsApp del negocio', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('el admin carga el WhatsApp y se guarda', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('whatsapp', '11 2345-6789')
            ->call('guardar')
            ->assertHasNoErrors();

        expect(Negocio::first()->whatsapp)->toBe('11 2345-6789');
    });

    test('rechaza un WhatsApp con letras o muy corto', function (string $valor) {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('whatsapp', $valor)
            ->call('guardar')
            ->assertHasErrors(['whatsapp']);
    })->with(['llamame', '1234']);

    test('el botón Probar aparece solo con un número válido', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('whatsapp', '11 23')
            ->assertDontSee('Probar: abrir el chat')
            ->set('whatsapp', '11 2345-6789')
            ->assertSee('Probar: abrir el chat')
            ->assertSee('https://wa.me/5491123456789?text=', false);
    });
});

describe('vidriera', function () {
    test('con WhatsApp muestra el botón flotante con mensaje listo', function () {
        Negocio::create(['nombre' => 'Peluquería Lola', 'whatsapp' => '11 2345-6789']);

        $link = 'https://wa.me/5491123456789?text='.rawurlencode('Hola Peluquería Lola! Quiero consultar por un turno.');

        $this->get('/')->assertOk()
            ->assertSee($link, false)
            ->assertSee('Escribinos por WhatsApp');
    });

    test('sin WhatsApp no hay botón', function () {
        Negocio::create(['nombre' => 'Lola', 'telefono' => '11 5555-1234']);

        $this->get('/')->assertOk()->assertDontSee('wa.me')->assertDontSee('Escribinos por WhatsApp');
    });
});

describe('agenda', function () {
    beforeEach(function () {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
        Negocio::create(['nombre' => 'Peluquería Lola']);
        $this->admin = User::factory()->admin()->create();
        $this->ana = Profesional::factory()->create();
        $this->ana->user->update(['name' => 'Ana']);
        $this->corte = Servicio::factory()->create(['nombre' => 'Corte']);
        $this->carla = User::factory()->create(['name' => 'Carla Pérez', 'telefono' => '11 2345-6789']);
    });

    test('arma los textos de confirmación y recordatorio con los datos del turno', function () {
        $turno = Turno::factory()->for($this->ana)->for($this->corte)->for($this->carla, 'cliente')->el('2026-12-07 10:00')->create();
        $negocio = Negocio::first();

        expect(WhatsApp::textoTurno($turno, WhatsApp::CONFIRMACION, $negocio))
            ->toBe('Hola Carla! Te confirmamos tu turno en Peluquería Lola: Corte con Ana, el lunes 7/12 a las 10:00. ¡Te esperamos!')
            ->and(WhatsApp::textoTurno($turno, WhatsApp::RECORDATORIO, $negocio))
            ->toBe('Hola Carla! Te recordamos tu turno en Peluquería Lola: Corte con Ana, el lunes 7/12 a las 10:00. Si no podés venir, avisanos por acá.');
    });

    test('el texto de cambio de horario aparece solo si el turno se reprogramó', function () {
        $turno = Turno::factory()->for($this->ana)->for($this->corte)->for($this->carla, 'cliente')->el('2026-12-08 11:00')->create();
        expect(WhatsApp::opcionesPara($turno))->not->toHaveKey(WhatsApp::CAMBIO);

        $turno->update(['inicio_anterior' => CarbonImmutable::parse('2026-12-07 10:00')]);

        expect(WhatsApp::opcionesPara($turno))->toHaveKey(WhatsApp::CAMBIO)
            ->and(WhatsApp::textoTurno($turno, WhatsApp::CAMBIO, Negocio::first()))
            ->toBe('Hola Carla! Tu turno en Peluquería Lola cambió de horario: ahora es el martes 8/12 a las 11:00 (Corte con Ana). Antes era el lunes 7/12 a las 10:00.');
    });

    test('un turno cancelado no ofrece mensajes, solo abrir el chat', function () {
        $turno = Turno::factory()->cancelado()->for($this->ana)->for($this->corte)->for($this->carla, 'cliente')->el('2026-12-07 10:00')->create();

        expect(WhatsApp::opcionesPara($turno))->toBe([]);
    });

    test('la Agenda muestra los mensajes listos para cada turno', function () {
        $turno = Turno::factory()->for($this->ana)->for($this->corte)->for($this->carla, 'cliente')->el('2026-12-07 10:00')->create();
        $confirmacion = $this->carla->whatsappUrl(WhatsApp::textoTurno($turno, WhatsApp::CONFIRMACION, Negocio::first()));

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSee('Mandar confirmación')
            ->assertSee('Mandar recordatorio')
            ->assertSee('Solo abrir el chat')
            ->assertSee(e($confirmacion), false);
    });

    test('el profesional también puede mandar los mensajes de sus turnos', function () {
        Turno::factory()->for($this->ana)->for($this->corte)->for($this->carla, 'cliente')->el('2026-12-07 10:00')->create();

        Livewire::actingAs($this->ana->user)->test(Agenda::class)->assertSee('Mandar confirmación');
    });

    test('un cliente sin teléfono no tiene botón de WhatsApp', function () {
        $diego = User::factory()->sinTelefono()->create();
        Turno::factory()->for($this->ana)->for($this->corte)->for($diego, 'cliente')->el('2026-12-07 10:00')->create();

        Livewire::actingAs($this->admin)->test(Agenda::class)->assertDontSee('Mandar confirmación');
    });
});
