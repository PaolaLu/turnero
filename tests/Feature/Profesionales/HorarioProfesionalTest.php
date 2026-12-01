<?php

use App\Livewire\Admin\HorarioProfesional;
use App\Models\HorarioAtencion;
use App\Models\Profesional;
use App\Models\User;
use Livewire\Livewire;

// Sprint 2, HU4: horario de cada profesional.

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->profesional = Profesional::factory()->create();

    // Negocio: lunes 9 a 13 y 16 a 20, martes 9 a 18, resto cerrado.
    HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '09:00', 'cierre' => '13:00']);
    HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '16:00', 'cierre' => '20:00']);
    HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '18:00']);
});

function pantallaHorario(User $admin, Profesional $profesional)
{
    return Livewire::actingAs($admin)->test(HorarioProfesional::class, ['profesional' => $profesional]);
}

describe('acceso', function () {
    test('el admin ve el horario del profesional', function () {
        $this->actingAs($this->admin)
            ->get(route('admin.profesionales.horario', $this->profesional))
            ->assertOk()
            ->assertSee('Horario de '.$this->profesional->user->name)
            ->assertSee('Igual que el negocio');
    });

    test('profesional y cliente no pueden entrar', function () {
        $this->actingAs($this->profesional->user)->get(route('admin.profesionales.horario', $this->profesional))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.profesionales.horario', $this->profesional))->assertForbidden();
    });

    test('la lista de profesionales enlaza al horario', function () {
        $this->actingAs($this->admin)->get('/admin/profesionales')
            ->assertSee(route('admin.profesionales.horario', $this->profesional))
            ->assertSee('Horario: igual que el negocio');
    });
});

describe('igual que el negocio', function () {
    test('por defecto usa las franjas del negocio', function () {
        expect($this->profesional->horario_propio)->toBeFalse()
            ->and($this->profesional->franjasDelDia(1)->all())->toBe([
                ['apertura' => '09:00', 'cierre' => '13:00'],
                ['apertura' => '16:00', 'cierre' => '20:00'],
            ])
            ->and($this->profesional->franjasDelDia(3)->all())->toBe([]);
    });

    test('si cambia el horario del negocio, el del profesional también', function () {
        HorarioAtencion::create(['dia_semana' => 3, 'apertura' => '10:00', 'cierre' => '12:00']);

        expect($this->profesional->franjasDelDia(3)->all())->toBe([['apertura' => '10:00', 'cierre' => '12:00']]);
    });

    test('al elegir horario propio arranca con una copia del negocio', function () {
        pantallaHorario($this->admin, $this->profesional)
            ->set('horarioPropio', true)
            ->assertSet('horarios.1.1.apertura', '16:00')
            ->assertSee('No atiende');
    });
});

describe('horario propio', function () {
    test('guarda un horario propio dentro del negocio', function () {
        pantallaHorario($this->admin, $this->profesional)
            ->set('horarioPropio', true)
            ->set('horarios.1', [['apertura' => '10:00', 'cierre' => '12:00']])
            ->set('horarios.2', [])
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('horario-guardado');

        $this->profesional->refresh();
        expect($this->profesional->horario_propio)->toBeTrue()
            ->and($this->profesional->franjasDelDia(1)->all())->toBe([['apertura' => '10:00', 'cierre' => '12:00']])
            ->and($this->profesional->franjasDelDia(2)->all())->toBe([]);
    });

    test('no puede atender fuera del horario del negocio', function () {
        pantallaHorario($this->admin, $this->profesional)
            ->set('horarioPropio', true)
            ->set('horarios.1', [['apertura' => '08:00', 'cierre' => '12:00']])
            ->call('guardar')
            ->assertHasErrors('horarios.1')
            ->assertSee('El horario del Lunes tiene que estar dentro del horario del negocio (09:00 a 13:00 y 16:00 a 20:00).');

        expect($this->profesional->fresh()->horario_propio)->toBeFalse();
    });

    test('una franja que cruza el corte del mediodía no entra', function () {
        pantallaHorario($this->admin, $this->profesional)
            ->set('horarioPropio', true)
            ->set('horarios.1', [['apertura' => '12:00', 'cierre' => '17:00']])
            ->call('guardar')
            ->assertHasErrors('horarios.1');
    });

    test('no puede atender un día que el negocio está cerrado', function () {
        pantallaHorario($this->admin, $this->profesional)
            ->set('horarioPropio', true)
            ->set('horarios.6', [['apertura' => '10:00', 'cierre' => '12:00']])
            ->call('guardar')
            ->assertHasErrors('horarios.6')
            ->assertSee('El negocio está cerrado los Sábado');
    });

    test('valida horas y superposición como en "Mi negocio"', function () {
        pantallaHorario($this->admin, $this->profesional)
            ->set('horarioPropio', true)
            ->set('horarios.2', [['apertura' => '09:00', 'cierre' => '12:00'], ['apertura' => '11:00', 'cierre' => '14:00']])
            ->call('guardar')
            ->assertHasErrors('horarios.2')
            ->assertSee('Las franjas de Martes se superponen.');

        pantallaHorario($this->admin, $this->profesional)
            ->set('horarioPropio', true)
            ->set('horarios.2', [['apertura' => '12:00', 'cierre' => '10:00']])
            ->call('guardar')
            ->assertHasErrors(['horarios.2.0.cierre' => 'after']);
    });

    test('volver a "igual que el negocio" borra sus franjas', function () {
        $this->profesional->update(['horario_propio' => true]);
        $this->profesional->horarios()->create(['dia_semana' => 2, 'apertura' => '10:00', 'cierre' => '11:00']);

        pantallaHorario($this->admin, $this->profesional)
            ->assertSet('horarioPropio', true)
            ->assertSet('horarios.2.0.apertura', '10:00')
            ->set('horarioPropio', false)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->profesional->refresh();
        expect($this->profesional->horario_propio)->toBeFalse()
            ->and($this->profesional->horarios()->count())->toBe(0)
            ->and($this->profesional->franjasDelDia(2)->all())->toBe([['apertura' => '09:00', 'cierre' => '18:00']]);
    });

    test('si después el negocio achica su horario, las franjas efectivas se recortan', function () {
        $this->profesional->update(['horario_propio' => true]);
        $this->profesional->horarios()->create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '18:00']);

        // El negocio pasa a cortar al mediodía el martes.
        HorarioAtencion::where('dia_semana', 2)->delete();
        HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '12:00']);
        HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '14:00', 'cierre' => '20:00']);

        expect($this->profesional->franjasDelDia(2)->all())->toBe([
            ['apertura' => '09:00', 'cierre' => '12:00'],
            ['apertura' => '14:00', 'cierre' => '18:00'],
        ]);
    });
});
