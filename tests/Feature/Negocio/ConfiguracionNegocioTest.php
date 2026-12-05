<?php

use App\Livewire\Admin\ConfiguracionNegocio;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

// HU5: el admin configura nombre, contacto, logo y horarios del negocio.

/** Datos válidos para el formulario. */
function datosNegocio(array $cambios = []): array
{
    return array_merge([
        'nombre' => 'Peluquería Lola',
        'descripcion' => 'Cortes y color en Palermo',
        'telefono' => '+54 11 5555-1234',
        'email' => 'hola@lola.test',
        'direccion' => 'Av. Siempreviva 742',
    ], $cambios);
}

describe('acceso', function () {
    test('el admin ve "Mi negocio"', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/negocio')
            ->assertOk()
            ->assertSee('Horarios de atención')
            ->assertSeeLivewire(ConfiguracionNegocio::class);
    });

    test('profesional y cliente no pueden entrar', function (string $estado) {
        $usuario = $estado === 'profesional'
            ? User::factory()->profesional()->create()
            : User::factory()->create();

        $this->actingAs($usuario)->get('/admin/negocio')->assertForbidden();
    })->with(['profesional', 'cliente']);

    test('el formulario muestra cada sección una sola vez', function () {
        $html = $this->actingAs(User::factory()->admin()->create())->get('/admin/negocio')->getContent();

        expect(substr_count($html, 'Horarios de atención'))->toBe(1)
            ->and(substr_count($html, '+ Agregar franja'))->toBe(7)
            ->and(substr_count($html, 'id="logo"'))->toBe(1);
    });

    test('un visitante va al login', function () {
        $this->get('/admin/negocio')->assertRedirect('/login');
    });

    test('solo el admin ve el link en el menú', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertSee('Mi negocio');
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee('Mi negocio');
    });
});

describe('datos y horarios', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

    test('no hay horario inicial: todos los días arrancan cerrados', function () {
        expect(HorarioAtencion::count())->toBe(0);

        $this->get('/')->assertDontSee('Horarios de atención');
    });

    test('guarda los datos del negocio', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('negocio-guardado');

        expect(Negocio::count())->toBe(1)
            ->and(Negocio::first()->nombre)->toBe('Peluquería Lola')
            ->and(Negocio::first()->telefono)->toBe('+54 11 5555-1234');
    });

    test('guardar dos veces no crea otro negocio', function () {
        Livewire::test(ConfiguracionNegocio::class)->fill(datosNegocio())->call('guardar');
        Livewire::test(ConfiguracionNegocio::class)->set('nombre', 'Otro nombre')->call('guardar');

        expect(Negocio::count())->toBe(1)
            ->and(Negocio::first()->nombre)->toBe('Otro nombre');
    });

    test('el nombre es obligatorio', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->set('nombre', '')
            ->call('guardar')
            ->assertHasErrors(['nombre' => 'required']);
    });

    test('guarda horario cortado (varias franjas en un día)', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->call('agregarFranja', 1)
            ->call('agregarFranja', 1)
            ->set('horarios.1.0', ['apertura' => '16:00', 'cierre' => '20:00'])
            ->set('horarios.1.1', ['apertura' => '09:00', 'cierre' => '13:00'])
            ->call('guardar')
            ->assertHasNoErrors();

        expect(HorarioAtencion::where('dia_semana', 1)->count())->toBe(2)
            ->and(HorarioAtencion::semana()[1]['texto'])->toBe('09:00 a 13:00 y 16:00 a 20:00')
            ->and(HorarioAtencion::semana()[2]['texto'])->toBe('Cerrado');
    });

    test('quitar todas las franjas deja el día cerrado', function () {
        HorarioAtencion::create(['dia_semana' => 3, 'apertura' => '09:00', 'cierre' => '18:00']);

        Livewire::test(ConfiguracionNegocio::class)
            ->assertSet('horarios.3.0.apertura', '09:00')
            ->call('quitarFranja', 3, 0)
            ->call('guardar')
            ->assertHasNoErrors();

        expect(HorarioAtencion::where('dia_semana', 3)->exists())->toBeFalse();
    });

    test('el cierre tiene que ser después de la apertura', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->call('agregarFranja', 3)
            ->set('horarios.3.0', ['apertura' => '18:00', 'cierre' => '09:00'])
            ->call('guardar')
            ->assertHasErrors(['horarios.3.0.cierre' => 'after'])
            ->assertSee('El cierre tiene que ser después de la apertura.');
    });

    test('una franja necesita las dos horas', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->call('agregarFranja', 4)
            ->call('guardar')
            ->assertHasErrors(['horarios.4.0.apertura', 'horarios.4.0.cierre']);
    });

    test('las franjas de un mismo día no se pueden superponer', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->call('agregarFranja', 5)
            ->call('agregarFranja', 5)
            ->set('horarios.5.0', ['apertura' => '09:00', 'cierre' => '13:00'])
            ->set('horarios.5.1', ['apertura' => '12:00', 'cierre' => '18:00'])
            ->call('guardar')
            ->assertHasErrors(['horarios.5'])
            ->assertSee('Las franjas de Viernes se superponen.');

        expect(HorarioAtencion::count())->toBe(0);
    });

    test('no se puede agregar una franja a un día inexistente', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->call('agregarFranja', 9)
            ->assertNotSet('horarios.9', [['apertura' => null, 'cierre' => null]]);
    });
});

describe('logo', function () {
    beforeEach(function () {
        Storage::fake('uploads');
        $this->actingAs(User::factory()->admin()->create());
    });

    test('sube el logo al disco público', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->set('logo', UploadedFile::fake()->image('logo.png', 300, 300))
            ->call('guardar')
            ->assertHasNoErrors();

        $ruta = Negocio::first()->logo_path;
        expect($ruta)->toStartWith('logos/');
        Storage::disk('uploads')->assertExists($ruta);
    });

    test('al cambiar el logo se borra el anterior', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->set('logo', UploadedFile::fake()->image('uno.png'))
            ->call('guardar');
        $anterior = Negocio::first()->logo_path;

        Livewire::test(ConfiguracionNegocio::class)
            ->set('logo', UploadedFile::fake()->image('dos.png'))
            ->call('guardar');

        Storage::disk('uploads')->assertMissing($anterior);
        Storage::disk('uploads')->assertExists(Negocio::first()->logo_path);
    });

    test('rechaza archivos que no son imagen o pesan más de 1 MB', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->set('logo', UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'))
            ->call('guardar')
            ->assertHasErrors(['logo']);

        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->set('logo', UploadedFile::fake()->image('grande.png')->size(2048))
            ->call('guardar')
            ->assertHasErrors(['logo' => 'max']);
    });

    test('quitar el logo borra el archivo', function () {
        Livewire::test(ConfiguracionNegocio::class)
            ->fill(datosNegocio())
            ->set('logo', UploadedFile::fake()->image('logo.png'))
            ->call('guardar');
        $ruta = Negocio::first()->logo_path;

        Livewire::test(ConfiguracionNegocio::class)->call('quitarLogo');

        Storage::disk('uploads')->assertMissing($ruta);
        expect(Negocio::first()->logo_path)->toBeNull();
    });
});

describe('se muestra en el sitio', function () {
    test('el nombre, la descripción, el contacto y los horarios aparecen en el inicio', function () {
        Negocio::create(datosNegocio());
        HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '09:00', 'cierre' => '18:00']);

        $this->get('/')
            ->assertSee('Peluquería Lola')
            ->assertSee('Cortes y color en Palermo')
            ->assertSee('Av. Siempreviva 742')
            ->assertSee('Horarios de atención')
            ->assertSee('09:00 a 18:00');
    });

    test('el manifest usa el nombre del negocio y los íconos con ruta relativa', function () {
        Negocio::create(datosNegocio());

        $respuesta = $this->get('/manifest.webmanifest');

        $respuesta->assertJsonPath('name', 'Peluquería Lola')
            ->assertJsonPath('description', 'Cortes y color en Palermo');
        expect(collect($respuesta->json('icons'))->pluck('src')->every(fn ($src) => str_starts_with($src, '/icons/')))->toBeTrue();
    });

    test('sin negocio cargado se usa APP_NAME', function () {
        $this->get('/')->assertSee(config('app.name'));
    });
});
