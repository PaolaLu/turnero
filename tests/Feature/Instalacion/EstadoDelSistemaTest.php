<?php

use App\Models\Negocio;
use App\Models\User;
use App\Notifications\EmailDePrueba;
use App\Services\EstadoDelSistema;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// Sprint 6, HU1: revisar que la instalación esté lista para funcionar en Hostinger.

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-12-07 10:00'));
});

/** Busca un chequeo por su nombre. */
function chequeo(string $nombre): array
{
    return collect(app(EstadoDelSistema::class)->chequeos())->firstWhere('nombre', $nombre);
}

describe('latido del cron', function () {
    test('la tarea programada registra un latido cada minuto', function () {
        $tarea = collect(app(Schedule::class)->events())
            ->first(fn ($e) => $e->description === 'latido-del-cron');

        expect($tarea)->not->toBeNull()
            ->and($tarea->expression)->toBe('* * * * *');

        $tarea->run(app());

        expect(EstadoDelSistema::ultimoLatido()?->equalTo(now()))->toBeTrue();
    });

    test('sin latido el cron figura como "nunca corrió"', function () {
        expect(chequeo('Tarea programada (cron)'))
            ->estado->toBe('error')
            ->detalle->toBe('Nunca corrió.');
    });

    test('con un latido reciente está bien, y a los 6 minutos ya no', function () {
        EstadoDelSistema::registrarLatido();
        expect(chequeo('Tarea programada (cron)'))
            ->estado->toBe('ok')
            ->detalle->toContain('07/12/2026 10:00');

        $this->travel(6)->minutes();
        expect(chequeo('Tarea programada (cron)')['estado'])->toBe('error');
    });

    test('la hora se muestra en la zona horaria del negocio', function () {
        config(['app.timezone' => 'America/Argentina/Buenos_Aires']);
        date_default_timezone_set('America/Argentina/Buenos_Aires');
        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'America/Argentina/Buenos_Aires'));

        EstadoDelSistema::registrarLatido();

        expect(EstadoDelSistema::ultimoLatido()->format('H:i'))->toBe('10:00');
    });
});

describe('chequeos', function () {
    test('en una instalación sana no hay errores salvo el cron que todavía no corrió', function () {
        $errores = collect(app(EstadoDelSistema::class)->chequeos())->where('estado', 'error')->pluck('nombre');

        expect($errores->all())->toBe(['Tarea programada (cron)']);

        EstadoDelSistema::registrarLatido();
        expect(app(EstadoDelSistema::class)->todoBien())->toBeTrue();
    });

    test('la base conectada y las tablas al día', function () {
        expect(chequeo('Base de datos')['estado'])->toBe('ok')
            ->and(chequeo('Tablas de la base'))->estado->toBe('ok')->detalle->toBe('Al día.');
    });

    test('APP_DEBUG=true en producción es un error', function () {
        app()->detectEnvironment(fn () => 'production');
        config(['app.debug' => true]);

        expect(chequeo('Modo depuración (APP_DEBUG)')['estado'])->toBe('error');

        config(['app.debug' => false]);
        expect(chequeo('Modo depuración (APP_DEBUG)')['estado'])->toBe('ok');
    });

    test('en producción, emails en modo log o sitio sin https son avisos', function () {
        app()->detectEnvironment(fn () => 'production');
        config(['mail.default' => 'log', 'app.url' => 'http://negocio.com']);

        expect(chequeo('Envío de emails')['estado'])->toBe('aviso')
            ->and(chequeo('Dirección del sitio (APP_URL)')['estado'])->toBe('aviso');

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.hostinger.com', 'mail.mailers.smtp.port' => 465, 'app.url' => 'https://negocio.com']);

        expect(chequeo('Envío de emails'))->estado->toBe('ok')->detalle->toContain('smtp.hostinger.com:465')
            ->and(chequeo('Dirección del sitio (APP_URL)')['estado'])->toBe('ok');
    });

    test('emails fallidos en la cola son un aviso', function () {
        config(['queue.default' => 'database']);
        expect(chequeo('Cola de emails'))->estado->toBe('ok')->detalle->toBe('0 esperando, 0 fallidos.');

        DB::table('failed_jobs')->insert([
            'uuid' => 'x-1', 'connection' => 'database', 'queue' => 'default',
            'payload' => '{}', 'exception' => 'SMTP', 'failed_at' => now(),
        ]);

        expect(chequeo('Cola de emails'))->estado->toBe('aviso')->detalle->toBe('0 esperando, 1 fallidos.');
    });

    test('sin clave de la aplicación es un error', function () {
        config(['app.key' => '']);

        expect(chequeo('Clave de la aplicación (APP_KEY)')['estado'])->toBe('error');
    });
});

describe('comando turnero:estado', function () {
    test('lista los chequeos y termina con error si falta el cron', function () {
        $this->artisan('turnero:estado')
            ->expectsOutputToContain('Base de datos: Conectada')
            ->expectsOutputToContain('Tarea programada (cron): Nunca corrió.')
            ->expectsOutputToContain('Hay puntos para corregir')
            ->assertExitCode(1);
    });

    test('con todo bien termina sin error', function () {
        EstadoDelSistema::registrarLatido();

        $this->artisan('turnero:estado')
            ->expectsOutputToContain('Todo listo para funcionar.')
            ->assertExitCode(0);
    });
});

describe('pantalla Estado del sistema', function () {
    beforeEach(function () {
        Negocio::create(['nombre' => 'Peluquería Lola']);
    });

    test('el admin la ve en su menú, con los chequeos', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/estado')
            ->assertOk()
            ->assertSee(route('admin.estado'))
            ->assertSee('Hay puntos para corregir.')
            ->assertSee('Versión de PHP')
            ->assertSee('Nunca corrió.')
            ->assertSee('Mandarme un email de prueba');
    });

    test('con el cron andando dice "Todo listo"', function () {
        EstadoDelSistema::registrarLatido();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/estado')
            ->assertOk()->assertSee('Todo listo para funcionar.');
    });

    test('profesionales y clientes no pueden entrar ni ven el enlace', function () {
        $cliente = User::factory()->create();
        $this->actingAs($cliente)->get('/admin/estado')->assertForbidden();
        $this->actingAs($cliente)->get('/dashboard')->assertDontSee('Estado del sistema');

        $this->actingAs(User::factory()->profesional()->create())->get('/admin/estado')->assertForbidden();
    });

    test('sin sesión manda a ingresar', function () {
        $this->get('/admin/estado')->assertRedirect('/login');
    });

    test('el email de prueba va a la cola, para el email del admin', function () {
        Notification::fake();
        $admin = User::factory()->admin()->create(['email' => 'duena@lola.test']);

        $this->actingAs($admin)->post('/admin/estado/email-de-prueba')
            ->assertRedirect('/admin/estado')
            ->assertSessionHas('status', 'email-prueba-en-cola');

        Notification::assertSentTo($admin, EmailDePrueba::class);

        $this->actingAs($admin)->get('/admin/estado')->assertSee('duena@lola.test');
    });
});
