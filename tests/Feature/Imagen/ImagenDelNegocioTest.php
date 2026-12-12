<?php

use App\Livewire\Admin\ConfiguracionNegocio;
use App\Models\Negocio;
use App\Models\Turno;
use App\Models\User;
use App\Support\ColoresDeMarca;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 7, HU1: color de marca, foto de portada, íconos y estados con color.

describe('paletas de color', function () {
    test('hay 8 colores y el índigo es el de por defecto', function () {
        expect(ColoresDeMarca::PALETAS)->toHaveCount(8)
            ->and(ColoresDeMarca::POR_DEFECTO)->toBe('indigo')
            ->and(ColoresDeMarca::existe('indigo'))->toBeTrue()
            ->and(ColoresDeMarca::existe('fucsia-fluo'))->toBeFalse();
    });

    test('todos los colores se leen bien (contraste AA, 4.5 a 1)', function (string $color) {
        $tonos = ColoresDeMarca::tonos($color);

        // Texto blanco sobre el botón y texto de color sobre el fondo clarito.
        expect(ColoresDeMarca::contraste($tonos[600], '255 255 255'))->toBeGreaterThanOrEqual(4.5)
            ->and(ColoresDeMarca::contraste($tonos[600], $tonos[50]))->toBeGreaterThanOrEqual(4.5)
            ->and(ColoresDeMarca::contraste($tonos[700], $tonos[50]))->toBeGreaterThanOrEqual(4.5);
    })->with(array_keys(ColoresDeMarca::PALETAS));

    test('arma las variables CSS y el color en hexadecimal', function () {
        expect(ColoresDeMarca::variablesCss('indigo'))->toContain('--marca-600: 79 70 229;')
            ->and(ColoresDeMarca::hex('indigo'))->toBe('#4f46e5')
            // Un color desconocido cae en el de por defecto.
            ->and(ColoresDeMarca::variablesCss('no-existe'))->toBe(ColoresDeMarca::variablesCss('indigo'));
    });

    test('ninguna vista usa el índigo fijo: todas usan el color de marca', function () {
        $conIndigo = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($archivo) => str_contains($archivo->getContents(), 'indigo-'))
            ->map(fn ($archivo) => $archivo->getRelativePathname())
            ->values()
            ->all();

        expect($conIndigo)->toBe([]);
    });
});

describe('elegir el color', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('un negocio nuevo usa el color por defecto', function () {
        expect((new Negocio)->colorMarca())->toBe('indigo')
            ->and((new Negocio)->forceFill(['color' => 'borrado'])->colorMarca())->toBe('indigo');
    });

    test('el admin elige un color y se guarda', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('color', 'verde')
            ->call('guardar')
            ->assertHasNoErrors();

        expect(Negocio::first()->color)->toBe('verde');
    });

    test('no acepta un color que no está en la lista', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('color', 'red; background: url(x)')
            ->call('guardar')
            ->assertHasErrors(['color']);
    });

    test('la vista previa usa el color elegido antes de guardar', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('color', 'naranja')
            ->assertSee(ColoresDeMarca::variablesCss('naranja'))
            ->assertSee('Vista previa');
    });

    test('Mi negocio muestra los 8 colores', function () {
        $html = $this->get('/admin/negocio')->assertOk()->getContent();

        expect(substr_count($html, 'name="color"'))->toBe(8);
    });
});

describe('el color se aplica en todo el sitio', function () {
    beforeEach(function () {
        Negocio::create(['nombre' => 'Lola', 'color' => 'rosa']);
    });

    test('en la vidriera, el login y el panel', function () {
        $variables = ColoresDeMarca::variablesCss('rosa');

        $this->get('/')->assertOk()->assertSee($variables, false);
        $this->get('/login')->assertOk()->assertSee($variables, false);
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertSee($variables, false);
    });

    test('la barra del celular y la app instalable usan el color', function () {
        $hex = ColoresDeMarca::hex('rosa');

        $this->get('/')->assertSee('<meta name="theme-color" content="'.$hex.'">', false);
        $this->get(route('pwa.manifest'))->assertJsonPath('theme_color', $hex);
    });
});

describe('foto de portada', function () {
    beforeEach(function () {
        Storage::fake('uploads');
        $this->actingAs(User::factory()->admin()->create());
    });

    test('sube la portada a uploads y se ve en la vidriera', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('portada', UploadedFile::fake()->image('local.jpg', 1200, 400))
            ->call('guardar')
            ->assertHasNoErrors();

        $negocio = Negocio::first();
        expect($negocio->portada_path)->toStartWith('portadas/')
            ->and($negocio->portadaUrl())->toBe('/uploads/'.$negocio->portada_path);
        Storage::disk('uploads')->assertExists($negocio->portada_path);

        Once::flush(); // Negocio::actual() se guarda por pedido; en el test es el mismo proceso.
        $this->get('/')->assertSee($negocio->portadaUrl());
    });

    test('al cambiar la portada se borra la anterior', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('portada', UploadedFile::fake()->image('una.jpg'))
            ->call('guardar');
        $anterior = Negocio::first()->portada_path;

        Livewire::test(ConfiguracionNegocio::class)
            ->set('portada', UploadedFile::fake()->image('otra.jpg'))
            ->call('guardar');

        Storage::disk('uploads')->assertMissing($anterior);
        Storage::disk('uploads')->assertExists(Negocio::first()->portada_path);
    });

    test('rechaza archivos que no son imagen o pesan más de 2 MB', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('portada', UploadedFile::fake()->create('menu.pdf', 10, 'application/pdf'))
            ->call('guardar')
            ->assertHasErrors(['portada']);

        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('portada', UploadedFile::fake()->image('enorme.jpg')->size(3000))
            ->call('guardar')
            ->assertHasErrors(['portada' => 'max']);
    });

    test('quitar la portada borra el archivo', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', 'Lola')
            ->set('portada', UploadedFile::fake()->image('local.jpg'))
            ->call('guardar');
        $ruta = Negocio::first()->portada_path;

        Livewire::test(ConfiguracionNegocio::class)->call('quitarPortada');

        Storage::disk('uploads')->assertMissing($ruta);
        expect(Negocio::first()->portada_path)->toBeNull();
    });

    test('sin portada la vidriera se ve igual', function () {
        Negocio::create(['nombre' => 'Lola']);

        $this->get('/')->assertOk()->assertDontSee('/uploads/portadas/');
    });
});

describe('estados de turno con color e ícono', function () {
    test('cada estado tiene su color, ícono y texto', function (string $estado, string $para, string $texto, string $color) {
        $turno = Turno::factory()->create(['estado' => $estado, 'cancelado_por' => $estado === Turno::CANCELADO ? Turno::CANCELADO_POR_NEGOCIO : null]);

        $html = Blade::render('<x-estado-turno :turno="$turno" :para="$para" />', ['turno' => $turno, 'para' => $para]);

        expect($html)->toContain($texto)->toContain($color)->toContain('<svg');
    })->with([
        'confirmado' => [Turno::CONFIRMADO, 'negocio', 'Confirmado', 'bg-green-100'],
        'pendiente para el negocio' => [Turno::PENDIENTE, 'negocio', 'Falta aprobar', 'bg-amber-100'],
        'pendiente para el cliente' => [Turno::PENDIENTE, 'cliente', 'Falta confirmar', 'bg-amber-100'],
        'cancelado para el negocio' => [Turno::CANCELADO, 'negocio', 'Cancelado', 'bg-gray-100'],
        'cancelado para el cliente' => [Turno::CANCELADO, 'cliente', 'Cancelado por el negocio', 'bg-gray-100'],
    ]);

    test('un turno ya pasado figura como Pasado para el cliente', function () {
        $turno = Turno::factory()->el(now()->subDay()->format('Y-m-d 10:00'))->create();

        expect(Blade::render('<x-estado-turno :turno="$turno" para="cliente" />', ['turno' => $turno]))->toContain('Pasado');
    });
});

describe('íconos', function () {
    test('un ícono conocido se dibuja y uno desconocido no rompe la página', function () {
        expect(Blade::render('<x-icono nombre="calendar-days" class="h-6 w-6" />'))
            ->toContain('<svg')->toContain('h-6 w-6')->toContain('aria-hidden="true"')
            ->and(trim(Blade::render('<x-icono nombre="no-existe" />')))->toBe('');
    });

    test('el inicio del panel muestra accesos según el rol', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
            ->assertOk()->assertSee('Mi negocio')->assertSee('Profesionales')->assertSee('Feriados y cierres');

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()->assertSee('Reservar turno')->assertSee('Mis turnos')->assertDontSee('Feriados y cierres');
    });
});
