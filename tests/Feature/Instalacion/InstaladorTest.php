<?php

use App\Enums\Role;
use App\Models\Negocio;
use App\Models\User;
use App\Services\Instalador;
use App\Support\ArchivoEnv;
use Dotenv\Dotenv;
use Illuminate\Support\Facades\File;

// Sprint 6, HU2: instalador web (/instalar) y botón "Aplicar actualización".

beforeEach(function () {
    // Un .env de prueba en una carpeta temporal: nunca se toca el .env real.
    $this->carpeta = sys_get_temp_dir().'/turnero-instalador-'.uniqid();
    File::ensureDirectoryExists($this->carpeta);
    File::put($this->carpeta.'/.env', File::get(base_path('.env.produccion.example')));
    app()->useEnvironmentPath($this->carpeta);

    config(['turnero.instalado' => false]);
    Instalador::olvidar();

    // Los tests usan SQLite en memoria: la conexión a MySQL se simula.
    $this->instalador = $this->partialMock(Instalador::class, function ($mock) {
        $mock->shouldAllowMockingProtectedMethods();
    });
});

afterEach(function () {
    File::deleteDirectory($this->carpeta);
    Instalador::olvidar();
});

/** Lo que el .env de prueba dice ahora. */
function envDePrueba(): array
{
    return Dotenv::parse(File::get(app()->environmentFilePath()));
}

/** Datos válidos del formulario. */
function datosDeInstalacion(array $cambios = []): array
{
    return array_merge([
        'host' => 'localhost', 'puerto' => 3306,
        'base' => 'u123_turnos', 'usuario' => 'u123_turnos', 'clave' => "cl'av\$e #1",
        'negocio' => 'Peluquería Lola', 'url' => 'https://turnos.lola.com/',
        'admin_nombre' => 'Lola', 'admin_email' => 'lola@lola.com',
        'admin_clave' => 'secreta123', 'admin_clave_confirmation' => 'secreta123',
    ], $cambios);
}

describe('antes de instalar', function () {
    test('cualquier página lleva al instalador', function () {
        $this->get('/')->assertRedirect('/instalar');
        $this->get('/login')->assertRedirect('/instalar');
    });

    test('el instalador muestra la revisión del servidor y el formulario', function () {
        $this->get('/instalar')->assertOk()
            ->assertSee('Instalar el sistema de turnos')
            ->assertSee('Versión de PHP')
            ->assertSee('Archivo de configuración (.env)')
            ->assertSee('Nombre de la base')
            ->assertSee('Tu cuenta de administrador')
            ->assertSee('value="'.rtrim(url('/'), '/').'"', false);
    });

    test('una instalación vieja (ya tiene un admin, sin TURNERO_INSTALADO) cuenta como instalada', function () {
        User::factory()->admin()->create();

        $this->get('/')->assertOk();
        $this->get('/instalar')->assertNotFound();
    });
});

describe('instalar', function () {
    test('guarda el .env, crea las tablas, el negocio y el admin, y se bloquea', function () {
        $this->instalador->shouldReceive('conectar')->andReturnNull();

        $this->post('/instalar', datosDeInstalacion())
            ->assertRedirect(route('login', ['instalado' => 1, 'email' => 'lola@lola.com']));

        $env = envDePrueba();
        expect($env['TURNERO_INSTALADO'])->toBe('true')
            ->and($env['APP_NAME'])->toBe('Peluquería Lola')
            ->and($env['APP_URL'])->toBe('https://turnos.lola.com')
            ->and($env['DB_DATABASE'])->toBe('u123_turnos')
            ->and($env['DB_PASSWORD'])->toBe("cl'av\$e #1")
            ->and($env['APP_ENV'])->toBe('production');

        $admin = User::where('email', 'lola@lola.com')->first();
        expect($admin->role)->toBe(Role::Admin)
            ->and($admin->hasVerifiedEmail())->toBeTrue()
            ->and(password_verify('secreta123', $admin->password))->toBeTrue()
            ->and(Negocio::first()->nombre)->toBe('Peluquería Lola');

        $this->get('/instalar')->assertNotFound();
        $this->post('/instalar', datosDeInstalacion())->assertNotFound();
    });

    test('después de instalar, el login avisa y trae el email', function () {
        config(['turnero.instalado' => true]);

        $this->get('/login?instalado=1&email=lola@lola.com')->assertOk()
            ->assertSee('el sistema quedó instalado')
            ->assertSee('value="lola@lola.com"', false);
    });

    test('si la base no conecta, explica por qué y no instala nada', function () {
        $this->instalador->shouldReceive('conectar')
            ->andThrow(new PDOException("SQLSTATE[HY000] [1045] Access denied for user 'u123'@'localhost'"));

        $this->from('/instalar')->post('/instalar', datosDeInstalacion())
            ->assertRedirect('/instalar')
            ->assertSessionHasErrors(['instalacion' => 'El usuario o la contraseña de la base no son correctos. Revisalos en hPanel > Bases de datos > Administración (y que el usuario esté asignado a esa base).'])
            ->assertSessionHasInput('base', 'u123_turnos')
            ->assertSessionMissing('_old_input.clave')
            ->assertSessionMissing('_old_input.admin_clave');

        expect(envDePrueba()['TURNERO_INSTALADO'])->toBe('false')
            ->and(User::count())->toBe(0);
    });

    test('nombre de base equivocado', function () {
        $this->instalador->shouldReceive('conectar')
            ->andThrow(new PDOException("SQLSTATE[HY000] [1049] Unknown database 'u123_otra'"));

        $this->post('/instalar', datosDeInstalacion())
            ->assertSessionHasErrors(['instalacion' => 'No existe una base con ese nombre. En Hostinger el nombre empieza con u123456789_ (copialo tal cual de hPanel).']);
    });

    test('valida el formulario', function () {
        $this->post('/instalar', datosDeInstalacion([
            'base' => '', 'url' => 'no es una url', 'admin_email' => 'lola',
            'admin_clave' => 'corta', 'admin_clave_confirmation' => 'otra',
        ]))->assertSessionHasErrors(['base', 'url', 'admin_email', 'admin_clave']);

        expect(User::count())->toBe(0);
    });

    test('si el email del admin ya existía (instalación a medias), lo convierte en admin', function () {
        $this->instalador->shouldReceive('conectar')->andReturnNull();
        User::factory()->create(['email' => 'lola@lola.com']);
        Instalador::olvidar();

        $this->post('/instalar', datosDeInstalacion())->assertRedirect();

        expect(User::count())->toBe(1)
            ->and(User::first()->role)->toBe(Role::Admin);
    });
});

describe('archivo .env', function () {
    test('cambia solo las claves pedidas, conserva los comentarios y agrega las que faltan', function () {
        $ruta = $this->carpeta.'/prueba.env';
        File::put($ruta, "# comentario\nAPP_NAME=Viejo\nOTRA=igual\n");

        (new ArchivoEnv($ruta))->guardar(['APP_NAME' => 'Nuevo nombre', 'NUEVA' => true]);

        expect(File::get($ruta))->toBe("# comentario\nAPP_NAME='Nuevo nombre'\nOTRA=igual\nNUEVA=true\n");
    });

    test('las contraseñas con símbolos se leen tal cual', function (string $clave) {
        $ruta = $this->carpeta.'/prueba.env';
        (new ArchivoEnv($ruta))->guardar(['CLAVE' => $clave]);

        expect(Dotenv::parse(File::get($ruta))['CLAVE'])->toBe($clave);
    })->with([
        'pesos' => ['a$b${X}c$1'],
        'comilla simple' => ["it's"],
        'comilla simple y pesos' => ['it\'s $x \\ "y"'],
        'numeral y espacios' => ['con espacio #numeral'],
        'barra invertida' => ['a\\b'],
    ]);

    test('primer arranque: crea el .env desde el ejemplo de producción con una clave nueva', function () {
        $carpeta = $this->carpeta.'/servidor';
        File::ensureDirectoryExists($carpeta);
        File::copy(base_path('.env.produccion.example'), $carpeta.'/.env.produccion.example');

        expect(ArchivoEnv::crearSiFalta($carpeta))->toBeTrue();

        $env = Dotenv::parse(File::get($carpeta.'/.env'));
        expect($env['APP_KEY'])->toStartWith('base64:')
            ->and(strlen(base64_decode(substr($env['APP_KEY'], 7))))->toBe(32)
            ->and($env['TURNERO_INSTALADO'])->toBe('false')
            ->and($env['APP_DEBUG'])->toBe('false');

        // Si ya existe, no lo toca.
        File::put($carpeta.'/.env', 'APP_KEY=mia');
        expect(ArchivoEnv::crearSiFalta($carpeta))->toBeFalse()
            ->and(File::get($carpeta.'/.env'))->toBe('APP_KEY=mia');
    });
});

describe('aplicar actualización', function () {
    beforeEach(function () {
        config(['turnero.instalado' => true]);
        Negocio::create(['nombre' => 'Peluquería Lola']);
    });

    test('con migraciones pendientes, el admin ve el botón y lo aplica', function () {
        $this->instalador->shouldReceive('actualizacionesPendientes')->andReturn(2);
        $this->instalador->shouldReceive('aplicarActualizacion')->once()->andReturn(2);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/estado')->assertOk()
            ->assertSee('Hay una actualización para aplicar.')
            ->assertSee('Aplicar actualización');

        $this->actingAs($admin)->post('/admin/estado/actualizar')
            ->assertRedirect('/admin/estado')
            ->assertSessionHas('status', 'actualizacion-aplicada');
    });

    test('sin pendientes no aparece el botón', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/estado')->assertOk()
            ->assertDontSee('Hay una actualización para aplicar.');
    });

    test('aplicarActualizacion corre las migraciones (sin pendientes no rompe nada)', function () {
        $instalador = new Instalador;

        expect($instalador->actualizacionesPendientes())->toBe(0)
            ->and($instalador->aplicarActualizacion())->toBe(0);
    });

    test('profesionales y clientes no pueden aplicarla', function () {
        $this->actingAs(User::factory()->create())->post('/admin/estado/actualizar')->assertForbidden();
        $this->actingAs(User::factory()->profesional()->create())->post('/admin/estado/actualizar')->assertForbidden();
    });
});
