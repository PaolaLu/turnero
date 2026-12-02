<?php

use App\Models\Negocio;
use App\Models\User;
use App\Notifications\AvisoDelNegocio;
use App\Notifications\EmailDePrueba;
use App\Notifications\InvitacionProfesional;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;

// Sprint 4, HU2: los emails van a la cola "database" y los procesa una tarea programada.

beforeEach(function () {
    Negocio::create([
        'nombre' => 'Peluquería Lola', 'email' => 'hola@lola.test',
        'telefono' => '11 4444 5555', 'direccion' => 'Av. Siempreviva 742',
    ]);
});

describe('cola', function () {
    test('los emails del negocio van a la cola con 3 intentos', function () {
        $aviso = new EmailDePrueba;

        expect($aviso)->toBeInstanceOf(ShouldQueue::class)
            ->and($aviso->tries)->toBe(3)
            ->and(new InvitacionProfesional)->toBeInstanceOf(AvisoDelNegocio::class);
    });

    test('con la cola database el email espera en "jobs" y sale al procesarla', function () {
        config(['queue.default' => 'database']);
        Mail::fake();

        Notification::route('mail', 'alguien@test.com')->notify(new EmailDePrueba);
        expect(DB::table('jobs')->count())->toBe(1);
        Mail::assertNothingOutgoing();

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        expect(DB::table('jobs')->count())->toBe(0)
            ->and(DB::table('failed_jobs')->count())->toBe(0);
    });

    test('la tarea programada procesa la cola cada minuto y termina al vaciarla', function () {
        $tarea = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'queue:work'));

        expect($tarea)->not->toBeNull()
            ->and($tarea->expression)->toBe('* * * * *')
            ->and($tarea->command)->toContain('--stop-when-empty')
            ->and($tarea->withoutOverlapping)->toBeTrue();
    });
});

describe('plantilla', function () {
    test('remitente con el nombre del negocio y respuestas al email del negocio', function () {
        $mail = (new EmailDePrueba)->toMail(User::factory()->make(['name' => 'Carla']));

        expect($mail->from)->toBe([config('mail.from.address'), 'Peluquería Lola'])
            ->and($mail->replyTo)->toBe([['hola@lola.test', 'Peluquería Lola']])
            ->and($mail->greeting)->toBe('¡Hola, Carla!')
            ->and($mail->salutation)->toBe('Saludos, Peluquería Lola');
    });

    test('sin email del negocio no agrega "responder a"', function () {
        Negocio::query()->update(['email' => null]);
        Once::flush();

        expect((new EmailDePrueba)->toMail(new AnonymousNotifiable)->replyTo)->toBe([]);
    });

    test('el email muestra el nombre y los datos de contacto del negocio, en español', function () {
        $html = (string) (new EmailDePrueba)->toMail(new AnonymousNotifiable)->render();

        expect($html)->toContain('Peluquería Lola')
            ->toContain('Av. Siempreviva 742 · 11 4444 5555 · hola@lola.test')
            ->toContain('¡Hola!')
            ->toContain('el envío de emails funciona')
            ->not->toContain('Laravel');
    });

    test('si el negocio tiene logo, va en el encabezado', function () {
        Negocio::query()->update(['logo_path' => 'logos/lola.png']);
        Once::flush();

        $html = (string) (new EmailDePrueba)->toMail(new AnonymousNotifiable)->render();

        expect($html)->toContain(url('/storage/logos/lola.png'));
    });
});

describe('comando de prueba', function () {
    test('pone un email de prueba en la cola', function () {
        Notification::fake();

        $this->artisan('turnero:email-prueba', ['email' => 'yo@test.com'])
            ->expectsOutputToContain('puesto en la cola')
            ->assertSuccessful();

        Notification::assertSentOnDemand(EmailDePrueba::class,
            fn ($n, $canales, $destino) => $destino->routes['mail'] === 'yo@test.com');
    });

    test('rechaza un email inválido', function () {
        Notification::fake();

        $this->artisan('turnero:email-prueba', ['email' => 'no-es-email'])->assertFailed();

        Notification::assertNothingSent();
    });
});
