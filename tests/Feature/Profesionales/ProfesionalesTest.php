<?php

use App\Enums\Role;
use App\Livewire\Admin\Profesionales;
use App\Models\Profesional;
use App\Models\User;
use App\Notifications\InvitacionProfesional;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

// Sprint 2, HU2: el admin da de alta a quienes atienden.

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create(['name' => 'Paola']);
});

/** Livewire de "Profesionales" con el admin logueado y el formulario abierto. */
function pantallaProfesionales(User $admin)
{
    return Livewire::actingAs($admin)->test(Profesionales::class)->call('nuevo');
}

describe('acceso', function () {
    test('el admin ve "Profesionales" y el enlace en el menú', function () {
        $this->actingAs($this->admin)
            ->get('/admin/profesionales')
            ->assertOk()
            ->assertSee('Todavía no cargaste profesionales')
            ->assertSee(route('admin.profesionales'))
            ->assertSeeLivewire(Profesionales::class);
    });

    test('profesional y cliente no pueden entrar', function (string $estado) {
        $usuario = $estado === 'profesional'
            ? User::factory()->profesional()->create()
            : User::factory()->create();

        $this->actingAs($usuario)->get('/admin/profesionales')->assertForbidden();
    })->with(['profesional', 'cliente']);
});

describe('alta', function () {
    test('crea el usuario profesional y le manda la invitación', function () {
        pantallaProfesionales($this->admin)
            ->set('nombre', 'Lola García')
            ->set('email', 'Lola@Ejemplo.test')
            ->set('descripcion', 'Colorista')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('Lola García')
            ->assertSee('Le mandamos a lola@ejemplo.test un email');

        $user = User::firstWhere('email', 'lola@ejemplo.test');
        expect($user->role)->toBe(Role::Profesional)
            ->and($user->profesional->descripcion)->toBe('Colorista')
            ->and($user->profesional->activo)->toBeTrue();

        Notification::assertSentTo($user, InvitacionProfesional::class);
    });

    test('la invitación está en español y trae el enlace', function () {
        $user = User::factory()->profesional()->create(['name' => 'Lola']);
        $mail = (new InvitacionProfesional)->toMail($user);

        expect($mail->subject)->toContain('Te sumaron como profesional')
            ->and($mail->actionText)->toBe('Crear mi contraseña')
            ->and($mail->actionUrl)->toContain('/invitacion/'.$user->id);
    });

    test('valida nombre y email', function (string $campo, string $valor) {
        pantallaProfesionales($this->admin)
            ->set('nombre', 'Lola')->set('email', 'lola@ejemplo.test')
            ->set($campo, $valor)
            ->call('guardar')
            ->assertHasErrors($campo);

        expect(Profesional::count())->toBe(0);
    })->with([
        'sin nombre' => ['nombre', ''],
        'sin email' => ['email', ''],
        'email inválido' => ['email', 'no-es-un-email'],
    ]);

    test('no usa el email de un cliente ni le cambia el rol', function () {
        $cliente = User::factory()->create(['email' => 'cliente@ejemplo.test']);

        pantallaProfesionales($this->admin)
            ->set('nombre', 'Otro')->set('email', 'cliente@ejemplo.test')
            ->call('guardar')
            ->assertHasErrors('email')
            ->assertSee('Ese email es de un cliente registrado');

        expect($cliente->fresh()->role)->toBe(Role::Cliente)
            ->and(Profesional::count())->toBe(0);
        Notification::assertNothingSent();
    });

    test('no repite el email de otro profesional', function () {
        Profesional::factory()->for(User::factory()->profesional()->state(['email' => 'lola@ejemplo.test']))->create();

        pantallaProfesionales($this->admin)
            ->set('nombre', 'Lola 2')->set('email', 'lola@ejemplo.test')
            ->call('guardar')
            ->assertHasErrors('email')
            ->assertSee('Ya hay un usuario con ese email');
    });
});

describe('edición, activar y reenviar', function () {
    test('edita nombre y descripción, pero no el email', function () {
        $profesional = Profesional::factory()->create();
        $emailOriginal = $profesional->user->email;

        pantallaProfesionales($this->admin)
            ->call('editar', $profesional->id)
            ->set('nombre', 'Nombre nuevo')
            ->set('descripcion', 'Barbero')
            ->set('email', 'otro@ejemplo.test')
            ->call('guardar')
            ->assertHasNoErrors();

        $profesional->refresh();
        expect($profesional->user->name)->toBe('Nombre nuevo')
            ->and($profesional->descripcion)->toBe('Barbero')
            ->and($profesional->user->email)->toBe($emailOriginal);
    });

    test('desactiva y vuelve a activar', function () {
        $profesional = Profesional::factory()->create();

        $pantalla = pantallaProfesionales($this->admin)->call('alternarActivo', $profesional->id)->assertSee('Inactivo');
        expect($profesional->fresh()->activo)->toBeFalse();

        $pantalla->call('alternarActivo', $profesional->id);
        expect($profesional->fresh()->activo)->toBeTrue();
    });

    test('reenvía la invitación', function () {
        $profesional = Profesional::factory()->create();

        pantallaProfesionales($this->admin)->call('reenviarInvitacion', $profesional->id)->assertSee('Reenviamos la invitación');

        Notification::assertSentTo($profesional->user, InvitacionProfesional::class);
    });
});

describe('Yo también atiendo', function () {
    test('crea el perfil del admin sin cambiarle el rol', function () {
        Livewire::actingAs($this->admin)->test(Profesionales::class)
            ->assertSee('Yo también atiendo')
            ->call('yoTambienAtiendo')
            ->assertSee('Paola')
            ->assertDontSee('¿Vos también atendés turnos?');

        expect($this->admin->fresh()->role)->toBe(Role::Admin)
            ->and($this->admin->profesional->activo)->toBeTrue()
            ->and($this->admin->profesional->esDelAdmin())->toBeTrue();
        Notification::assertNothingSent();
    });

    test('el admin sigue ingresando aunque desactive su perfil de profesional', function () {
        $this->admin->update(['password' => 'password']);
        Profesional::factory()->inactivo()->for($this->admin)->create();

        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($this->admin);
    });
});

describe('ingreso e invitación', function () {
    test('un profesional desactivado no puede ingresar', function () {
        $profesional = Profesional::factory()->inactivo()->create();

        $this->post('/login', ['email' => $profesional->user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Tu cuenta está desactivada. Consultá con el negocio.']);

        $this->assertGuest();
    });

    test('un profesional activo puede ingresar', function () {
        $profesional = Profesional::factory()->create();

        $this->post('/login', ['email' => $profesional->user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($profesional->user);
    });

    test('el enlace de la invitación verifica el email y lleva a crear la contraseña', function () {
        $user = User::factory()->profesional()->unverified()->create();
        Profesional::factory()->for($user)->create();

        $this->get(InvitacionProfesional::enlace($user))
            ->assertRedirectContains('/reset-password/')
            ->assertRedirectContains(urlencode($user->email));

        expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    });

    test('con el enlace crea su contraseña y después ingresa', function () {
        $user = User::factory()->profesional()->unverified()->create();
        Profesional::factory()->for($user)->create();

        $destino = $this->get(InvitacionProfesional::enlace($user))->headers->get('Location');
        $token = basename(parse_url($destino, PHP_URL_PATH));

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'clave-nueva-123',
            'password_confirmation' => 'clave-nueva-123',
        ])->assertSessionHasNoErrors();

        $this->post('/login', ['email' => $user->email, 'password' => 'clave-nueva-123']);
        $this->assertAuthenticatedAs($user);
    });

    test('un enlace vencido muestra un mensaje claro', function () {
        $user = User::factory()->profesional()->create();
        $enlace = InvitacionProfesional::enlace($user);

        $this->travel(InvitacionProfesional::DIAS_VALIDEZ + 1)->days();

        $this->get($enlace)->assertForbidden()->assertSee('El enlace venció');
    });

    test('un enlace modificado no sirve', function () {
        $user = User::factory()->profesional()->create();
        $otro = User::factory()->profesional()->create();
        $enlace = str_replace('/invitacion/'.$user->id, '/invitacion/'.$otro->id, InvitacionProfesional::enlace($user));

        $this->get($enlace)->assertForbidden();
    });

    test('la invitación no sirve para un cliente ni para un profesional desactivado', function () {
        $cliente = User::factory()->create();
        $inactivo = Profesional::factory()->inactivo()->create()->user;

        $this->get(URL::temporarySignedRoute('invitacion.aceptar', now()->addDay(), ['user' => $cliente->id]))->assertForbidden();
        $this->get(InvitacionProfesional::enlace($inactivo))->assertForbidden();
    });
});
