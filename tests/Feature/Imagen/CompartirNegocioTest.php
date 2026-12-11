<?php

use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use App\Support\CodigoQr;

// Sprint 7, HU4: "Compartir mi negocio" con link, código QR, cartel para imprimir y links por servicio.

/** Servicio que hace un profesional activo (así se ofrece al público). */
function servicioParaCompartir(array $datos = []): Servicio
{
    $servicio = Servicio::factory()->create($datos);
    Profesional::factory()->create()->servicios()->attach($servicio);

    return $servicio;
}

beforeEach(function () {
    Negocio::create(['nombre' => 'Peluquería Lola']);
});

describe('acceso', function () {
    test('solo el admin puede entrar', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/compartir')->assertOk();
        $this->actingAs(User::factory()->profesional()->create())->get('/admin/compartir')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/compartir')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/compartir/cartel')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/compartir/qr.svg')->assertForbidden();
    });

    test('un visitante va al login', function () {
        $this->get('/admin/compartir')->assertRedirect('/login');
    });

    test('el admin la encuentra en el menú y en el inicio', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
            ->assertSee(route('admin.compartir'))->assertSee('Compartir mi negocio');
    });
});

describe('pantalla', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('muestra el link de la vidriera con Copiar y el QR', function () {
        $this->get('/admin/compartir')->assertOk()
            ->assertSee('value="'.route('inicio').'"', false)
            ->assertSee('Copiar')
            ->assertSee('<svg', false)
            ->assertSee(route('admin.compartir.cartel'))
            ->assertSee(route('admin.compartir.qr', 'svg'));
    });

    test('ofrece mandar el link por WhatsApp', function () {
        $this->get('/admin/compartir')
            ->assertSee('https://wa.me/?text='.rawurlencode('Reservá tu turno en Peluquería Lola: '.route('inicio')), false);
    });

    test('muestra un link directo por cada servicio ofrecido', function () {
        $corte = servicioParaCompartir(['nombre' => 'Corte']);
        Servicio::factory()->inactivo()->create(['nombre' => 'Barba vieja']);

        $this->get('/admin/compartir')
            ->assertSee('Corte')
            ->assertSee('value="'.route('reservar', ['servicio' => $corte->id]).'"', false)
            ->assertSee(route('admin.compartir.cartel', ['servicio' => $corte->id]), false)
            ->assertDontSee('Barba vieja');
    });

    test('sin servicios avisa dónde cargarlos', function () {
        $this->get('/admin/compartir')->assertSee('Todavía no hay servicios para ofrecer');
    });
});

describe('código QR', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('se genera en el servidor, sin páginas externas', function () {
        $svg = CodigoQr::svg('https://lola.test/');

        expect($svg)->toStartWith('<svg')->not->toContain('<?xml')->not->toContain('http://api');
    });

    test('se descarga en SVG con un nombre claro', function () {
        $this->get('/admin/compartir/qr.svg')->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'attachment; filename="qr-peluqueria-lola.svg"');
    });

    test('se descarga en PNG si el servidor tiene GD', function () {
        if (! CodigoQr::pngDisponible()) {
            $this->markTestSkipped('Este PHP no tiene la extensión GD.');
        }

        $respuesta = $this->get('/admin/compartir/qr.png')->assertOk()->assertHeader('Content-Type', 'image/png');

        expect(substr($respuesta->getContent(), 1, 3))->toBe('PNG');
    });

    test('el QR de un servicio lleva su nombre en el archivo', function () {
        $corte = servicioParaCompartir(['nombre' => 'Corte de pelo']);

        $this->get('/admin/compartir/qr.svg?servicio='.$corte->id)->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="qr-peluqueria-lola-corte-de-pelo.svg"');
    });

    test('un formato o un servicio que no existe da 404', function () {
        $this->get('/admin/compartir/qr.pdf')->assertNotFound();
        $this->get('/admin/compartir/qr.svg?servicio=999')->assertNotFound();
        $inactivo = Servicio::factory()->inactivo()->create();
        $this->get('/admin/compartir/qr.svg?servicio='.$inactivo->id)->assertNotFound();
    });
});

describe('cartel para imprimir', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('tiene el nombre, "Reservá tu turno", el QR y el link corto', function () {
        $linkCorto = preg_replace('#^https?://#', '', rtrim(route('inicio'), '/'));

        $this->get('/admin/compartir/cartel')->assertOk()
            ->assertSeeInOrder(['Peluquería Lola', 'Reservá tu turno', '<svg', $linkCorto], false)
            ->assertSee('window.print()', false)
            ->assertSee('size: A4', false);
    });

    test('el cartel de un servicio muestra su nombre', function () {
        $corte = servicioParaCompartir(['nombre' => 'Corte de pelo']);

        $this->get('/admin/compartir/cartel?servicio='.$corte->id)->assertOk()
            ->assertSeeInOrder(['Reservá tu turno', 'Corte de pelo']);
    });
});
