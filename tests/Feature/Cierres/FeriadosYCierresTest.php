<?php

use App\Livewire\Admin\FeriadosYCierres;
use App\Models\Bloqueo;
use App\Models\Profesional;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

// Sprint 5, HU1: el admin carga feriados y cierres del negocio.
// "Ahora" es el lunes 7/12/2026 a las 08:00.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
});

/** Livewire con un admin logueado y el formulario abierto. */
function pantallaCierres()
{
    return Livewire::actingAs(User::factory()->admin()->create())->test(FeriadosYCierres::class)->call('nuevo');
}

describe('acceso', function () {
    test('el admin ve "Feriados y cierres" y el enlace en el menú', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/feriados-y-cierres')
            ->assertOk()
            ->assertSee('No tenés feriados ni cierres cargados')
            ->assertSee(route('admin.feriados'))
            ->assertSeeLivewire(FeriadosYCierres::class);
    });

    test('profesional y cliente no pueden entrar', function (string $rol) {
        $usuario = $rol === 'profesional' ? User::factory()->profesional()->create() : User::factory()->create();

        $this->actingAs($usuario)->get('/admin/feriados-y-cierres')->assertForbidden();
    })->with(['profesional', 'cliente']);

    test('sin sesión manda a ingresar', function () {
        $this->get('/admin/feriados-y-cierres')->assertRedirect('/login');
    });
});

describe('cargar', function () {
    test('el formulario nuevo viene con valores de ejemplo: mañana, una semana y la mañana', function () {
        pantallaCierres()
            ->assertSet('tipo', 'dia')
            ->assertSet('fechaDesde', '2026-12-08')
            ->assertSet('fechaHasta', '2026-12-15')
            ->assertSet('horaDesde', '09:00')
            ->assertSet('horaHasta', '13:00');
    });

    test('con los valores de ejemplo se guarda directo (varios días = una semana)', function () {
        pantallaCierres()->set('tipo', 'dias')->call('guardar')->assertHasNoErrors();

        expect(Bloqueo::sole()->cuandoTexto())->toBe('Del Martes 8/12 al Martes 15/12');
    });

    test('un día completo', function () {
        pantallaCierres()
            ->set('fechaDesde', '2026-12-25')
            ->set('motivo', ' Navidad ')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('bloqueo-guardado')
            ->assertSet('mostrarFormulario', false)
            ->assertSee('Viernes 25/12')
            ->assertSee('Navidad');

        $cierre = Bloqueo::sole();
        expect($cierre->profesional_id)->toBeNull()
            ->and($cierre->fecha_desde->toDateString())->toBe('2026-12-25')
            ->and($cierre->fecha_hasta->toDateString())->toBe('2026-12-25')
            ->and($cierre->esPorHoras())->toBeFalse()
            ->and($cierre->motivo)->toBe('Navidad');
    });

    test('varios días seguidos', function () {
        pantallaCierres()
            ->set('tipo', 'dias')
            ->set('fechaDesde', '2027-01-04')
            ->set('fechaHasta', '2027-01-15')
            ->set('motivo', 'Vacaciones')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('Del Lunes 4/1 al Viernes 15/1');

        expect(Bloqueo::sole()->fecha_hasta->toDateString())->toBe('2027-01-15');
    });

    test('unas horas de un día', function () {
        pantallaCierres()
            ->set('tipo', 'horas')
            ->set('fechaDesde', '2026-12-09')
            ->set('horaDesde', '14:00')
            ->set('horaHasta', '18:00')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('Miércoles 9/12 de 14:00 a 18:00')
            ->assertSee('Sin motivo');

        $cierre = Bloqueo::sole();
        expect($cierre->esPorHoras())->toBeTrue()
            ->and($cierre->motivo)->toBeNull();
    });

    test('valida fechas y horas', function (array $datos, string $campo) {
        pantallaCierres()->set($datos)->call('guardar')->assertHasErrors($campo);

        expect(Bloqueo::count())->toBe(0);
    })->with([
        'sin fecha' => [['fechaDesde' => ''], 'fechaDesde'],
        'fecha pasada' => [['fechaDesde' => '2026-12-06'], 'fechaDesde'],
        'hasta antes de desde' => [['tipo' => 'dias', 'fechaDesde' => '2026-12-20', 'fechaHasta' => '2026-12-10'], 'fechaHasta'],
        'hasta igual a desde' => [['tipo' => 'dias', 'fechaDesde' => '2026-12-20', 'fechaHasta' => '2026-12-20'], 'fechaHasta'],
        'más de un año' => [['tipo' => 'dias', 'fechaDesde' => '2026-12-20', 'fechaHasta' => '2027-12-21'], 'fechaHasta'],
        'sin horas' => [['tipo' => 'horas', 'fechaDesde' => '2026-12-09', 'horaDesde' => ''], 'horaDesde'],
        'hora fin antes' => [['tipo' => 'horas', 'fechaDesde' => '2026-12-09', 'horaDesde' => '18:00', 'horaHasta' => '14:00'], 'horaHasta'],
        'tipo inventado' => [['tipo' => 'semana', 'fechaDesde' => '2026-12-09'], 'tipo'],
        'motivo largo' => [['fechaDesde' => '2026-12-09', 'motivo' => str_repeat('a', 101)], 'motivo'],
    ]);
});

describe('editar y eliminar', function () {
    test('editar un día y pasarlo a unas horas', function () {
        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-24', 'fecha_hasta' => '2026-12-24', 'motivo' => 'Nochebuena']);

        Livewire::actingAs(User::factory()->admin()->create())->test(FeriadosYCierres::class)
            ->call('editar', $cierre->id)
            ->assertSet('tipo', 'dia')
            ->assertSet('fechaDesde', '2026-12-24')
            ->set('tipo', 'horas')
            ->set('horaDesde', '13:00')
            ->set('horaHasta', '20:00')
            ->call('guardar')
            ->assertHasNoErrors();

        expect($cierre->fresh()->esPorHoras())->toBeTrue()
            ->and(Bloqueo::count())->toBe(1);
    });

    test('se puede editar un cierre que ya empezó', function () {
        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-01', 'fecha_hasta' => '2026-12-10', 'motivo' => 'Obra']);

        Livewire::actingAs(User::factory()->admin()->create())->test(FeriadosYCierres::class)
            ->call('editar', $cierre->id)
            ->assertSet('tipo', 'dias')
            ->set('fechaHasta', '2026-12-12')
            ->call('guardar')
            ->assertHasNoErrors();

        expect($cierre->fresh()->fecha_hasta->toDateString())->toBe('2026-12-12');
    });

    test('eliminar', function () {
        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-25', 'fecha_hasta' => '2026-12-25']);

        Livewire::actingAs(User::factory()->admin()->create())->test(FeriadosYCierres::class)
            ->call('eliminar', $cierre->id)
            ->assertSee('No tenés feriados ni cierres cargados');

        expect(Bloqueo::count())->toBe(0);
    });

    test('no muestra cierres pasados ni ausencias de profesionales, y no deja tocarlas', function () {
        Bloqueo::create(['fecha_desde' => '2026-11-20', 'fecha_hasta' => '2026-11-20', 'motivo' => 'Cierre viejo']);
        $ausencia = Bloqueo::create(['profesional_id' => Profesional::factory()->create()->id,
            'fecha_desde' => '2026-12-10', 'fecha_hasta' => '2026-12-10', 'motivo' => 'Dentista']);

        $pantalla = Livewire::actingAs(User::factory()->admin()->create())->test(FeriadosYCierres::class)
            ->assertDontSee('Cierre viejo')
            ->assertDontSee('Dentista');

        expect(fn () => $pantalla->call('eliminar', $ausencia->id))
            ->toThrow(ModelNotFoundException::class);
    });

    test('ordena del más próximo al más lejano', function () {
        Bloqueo::create(['fecha_desde' => '2027-01-01', 'fecha_hasta' => '2027-01-01', 'motivo' => 'Año nuevo']);
        Bloqueo::create(['fecha_desde' => '2026-12-25', 'fecha_hasta' => '2026-12-25', 'motivo' => 'Navidad']);

        Livewire::actingAs(User::factory()->admin()->create())->test(FeriadosYCierres::class)
            ->assertSeeInOrder(['Navidad', 'Año nuevo']);
    });
});
