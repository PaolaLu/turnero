<?php

use App\Livewire\Admin\Servicios;
use App\Models\Servicio;
use App\Models\User;
use Livewire\Livewire;

// Sprint 2, HU1: el admin carga los servicios del negocio.

/** Livewire con un admin logueado. */
function pantallaServicios()
{
    return Livewire::actingAs(User::factory()->admin()->create())->test(Servicios::class)->call('nuevo');
}

describe('acceso', function () {
    test('el admin ve "Servicios"', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/servicios')
            ->assertOk()
            ->assertSee('Todavía no cargaste servicios')
            ->assertSeeLivewire(Servicios::class);
    });

    test('profesional y cliente no pueden entrar', function (string $estado) {
        $usuario = $estado === 'profesional'
            ? User::factory()->profesional()->create()
            : User::factory()->create();

        $this->actingAs($usuario)->get('/admin/servicios')->assertForbidden();
    })->with(['profesional', 'cliente']);

    test('sin sesión manda a ingresar', function () {
        $this->get('/admin/servicios')->assertRedirect('/login');
    });

    test('el menú del admin tiene el enlace a Servicios', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertSee(route('admin.servicios'));
    });
});

describe('alta y edición', function () {
    test('crea un servicio con precio', function () {
        pantallaServicios()
            ->call('nuevo')
            ->set('nombre', 'Corte de pelo')
            ->set('descripcion', 'Incluye lavado')
            ->set('duracion', '45')
            ->set('precio', '8000')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false)
            ->assertSee('Corte de pelo')
            ->assertSee('$ 8.000');

        $servicio = Servicio::sole();
        expect($servicio->duracion_minutos)->toBe(45)
            ->and($servicio->precio)->toBe('8000.00')
            ->and($servicio->activo)->toBeTrue();
    });

    test('el precio es opcional y acepta coma decimal', function () {
        pantallaServicios()->set('nombre', 'Consulta')->set('duracion', 30)->set('precio', '')->call('guardar')->assertHasNoErrors();
        pantallaServicios()->set('nombre', 'Brushing')->set('duracion', 30)->set('precio', '1250,50')->call('guardar')->assertHasNoErrors();

        expect(Servicio::firstWhere('nombre', 'Consulta')->precio)->toBeNull()
            ->and(Servicio::firstWhere('nombre', 'Brushing')->precioTexto())->toBe('$ 1.250,50');
    });

    test('valida los datos', function (string $campo, $valor, string $mensaje) {
        pantallaServicios()
            ->set('nombre', 'Corte')
            ->set('duracion', 30)
            ->set($campo, $valor)
            ->call('guardar')
            ->assertHasErrors($campo)
            ->assertSee($mensaje);

        expect(Servicio::count())->toBe(0);
    })->with([
        'sin nombre' => ['nombre', '', 'obligatorio'],
        'duración no múltiplo de 5' => ['duracion', 32, 'de 5 en 5'],
        'duración menor a 5' => ['duracion', 0, 'mínima es de 5'],
        'duración mayor a 8 horas' => ['duracion', 485, 'máxima es de 480'],
        'precio negativo' => ['precio', '-10', 'no puede ser negativo'],
        'precio que no es número' => ['precio', 'gratis', 'número'],
    ]);

    test('no permite dos servicios con el mismo nombre', function () {
        Servicio::factory()->create(['nombre' => 'Corte']);

        pantallaServicios()->set('nombre', 'Corte')->set('duracion', 30)->call('guardar')
            ->assertHasErrors('nombre')
            ->assertSee('Ya hay un servicio con ese nombre');
    });

    test('edita un servicio sin chocar con su propio nombre', function () {
        $servicio = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 30, 'precio' => 5000]);

        pantallaServicios()
            ->call('editar', $servicio->id)
            ->assertSet('nombre', 'Corte')
            ->assertSet('precio', '5000')
            ->set('duracion', 40)
            ->call('guardar')
            ->assertHasNoErrors();

        expect($servicio->fresh()->duracion_minutos)->toBe(40)
            ->and(Servicio::count())->toBe(1);
    });

    test('cancelar cierra el formulario sin guardar', function () {
        pantallaServicios()->call('nuevo')->set('nombre', 'Algo')->call('cancelar')
            ->assertSet('mostrarFormulario', false)
            ->assertSet('nombre', '');

        expect(Servicio::count())->toBe(0);
    });
});

describe('activar, desactivar y ordenar', function () {
    test('desactiva y vuelve a activar un servicio', function () {
        $servicio = Servicio::factory()->create();

        $pantalla = pantallaServicios()->call('alternarActivo', $servicio->id)->assertSee('Inactivo');
        expect($servicio->fresh()->activo)->toBeFalse();

        $pantalla->call('alternarActivo', $servicio->id);
        expect($servicio->fresh()->activo)->toBeTrue();
    });

    test('los nuevos van al final y se pueden subir y bajar', function () {
        $pantalla = pantallaServicios();
        foreach (['Corte', 'Color', 'Peinado'] as $nombre) {
            $pantalla->set('nombre', $nombre)->set('duracion', 30)->call('guardar');
        }
        $orden = fn () => Servicio::ordenados()->pluck('nombre')->all();

        expect($orden())->toBe(['Corte', 'Color', 'Peinado']);

        $pantalla->call('subir', Servicio::firstWhere('nombre', 'Peinado')->id);
        expect($orden())->toBe(['Corte', 'Peinado', 'Color']);

        $pantalla->call('bajar', Servicio::firstWhere('nombre', 'Corte')->id);
        expect($orden())->toBe(['Peinado', 'Corte', 'Color']);

        // El primero no sube más.
        $pantalla->call('subir', Servicio::firstWhere('nombre', 'Peinado')->id);
        expect($orden())->toBe(['Peinado', 'Corte', 'Color']);
    });
});

describe('textos del modelo', function () {
    test('duración legible', function (int $minutos, string $texto) {
        expect(Servicio::factory()->make(['duracion_minutos' => $minutos])->duracionTexto())->toBe($texto);
    })->with([
        [45, '45 min'],
        [60, '1 h'],
        [90, '1 h 30 min'],
        [480, '8 h'],
    ]);

    test('precio en formato argentino', function ($precio, ?string $texto) {
        expect(Servicio::factory()->make(['precio' => $precio])->precioTexto())->toBe($texto);
    })->with([
        [null, null],
        [8000, '$ 8.000'],
        [1250.5, '$ 1.250,50'],
        [0, '$ 0'],
    ]);
});
