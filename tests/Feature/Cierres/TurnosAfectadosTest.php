<?php

use App\Livewire\Admin\FeriadosYCierres;
use App\Livewire\Ausencias;
use App\Models\Bloqueo;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\TurnoActualizado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// Sprint 5, HU3: turnos ya reservados que caen en un cierre o ausencia.
// No se cancelan solos: se listan y el admin toca "Cancelar y avisar" (decisión D3).
// "Ahora" es el lunes 7/12/2026 a las 08:00.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
    Notification::fake();
    Negocio::create(['nombre' => 'Lola']);

    $this->ana = Profesional::factory()->for(User::factory()->profesional()->state(['name' => 'Ana']))->create();
    $this->beto = Profesional::factory()->for(User::factory()->profesional()->state(['name' => 'Beto']))->create();
    $this->admin = User::factory()->admin()->create();
});

/** Turno confirmado de un cliente con nombre, el día y hora dados. */
function turnoAfectado(Profesional $profesional, string $cliente, string $inicio, int $minutos = 60): Turno
{
    return Turno::factory()->for($profesional)->el($inicio, $minutos)
        ->for(User::factory()->state(['name' => $cliente]), 'cliente')->create();
}

describe('qué turnos quedan afectados', function () {
    test('un cierre del negocio afecta a todos los profesionales, solo en su horario', function () {
        $carla = turnoAfectado($this->ana, 'Carla', '2026-12-09 15:00');
        $diego = turnoAfectado($this->beto, 'Diego', '2026-12-09 17:30');
        turnoAfectado($this->ana, 'Antes', '2026-12-09 13:00');          // termina 14:00, justo cuando empieza el cierre
        turnoAfectado($this->ana, 'Otro día', '2026-12-10 15:00');
        Turno::factory()->for($this->ana)->el('2026-12-09 16:00', 60)->cancelado()->create();

        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-09', 'fecha_hasta' => '2026-12-09', 'hora_desde' => '14:00', 'hora_hasta' => '18:00']);

        expect($cierre->turnosAfectados()->pluck('id')->all())->toBe([$carla->id, $diego->id]);
    });

    test('una ausencia afecta solo a ese profesional, varios días seguidos', function () {
        $deAna = turnoAfectado($this->ana, 'Carla', '2026-12-11 10:00');
        turnoAfectado($this->beto, 'Diego', '2026-12-11 10:00');

        $ausencia = Bloqueo::create(['profesional_id' => $this->ana->id, 'fecha_desde' => '2026-12-10', 'fecha_hasta' => '2026-12-12']);

        expect($ausencia->turnosAfectados()->pluck('id')->all())->toBe([$deAna->id]);
    });

    test('los turnos que ya empezaron no cuentan', function () {
        turnoAfectado($this->ana, 'Carla', '2026-12-07 07:30');

        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07']);

        expect($cierre->turnosAfectados())->toBeEmpty();
    });
});

describe('el admin', function () {
    test('al guardar un cierre con turnos lo avisa y los lista, sin cancelarlos', function () {
        turnoAfectado($this->ana, 'Carla', '2026-12-25 10:00');

        Livewire::actingAs($this->admin)->test(FeriadosYCierres::class)
            ->call('nuevo')->set('fechaDesde', '2026-12-25')->set('motivo', 'Navidad')->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('Ojo: hay 1 turno reservado en ese horario')
            ->assertSee('Hay 1 turno reservado en este horario')
            ->assertSee('Viernes 25/12 a las 10:00')
            ->assertSee('Carla')
            ->assertSee('Cancelar y avisar');

        expect(Turno::sole()->estaCancelado())->toBeFalse();
        Notification::assertNothingSent();
    });

    test('"Cancelar y avisar" cancela ese turno y le manda el email al cliente', function () {
        $carla = turnoAfectado($this->ana, 'Carla', '2026-12-25 10:00');
        $diego = turnoAfectado($this->beto, 'Diego', '2026-12-25 11:00');
        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-25', 'fecha_hasta' => '2026-12-25']);

        Livewire::actingAs($this->admin)->test(FeriadosYCierres::class)
            ->assertSee('Cancelar todos y avisar')
            ->call('cancelarTurnoAfectado', $cierre->id, $carla->id)
            ->assertSee('Turno cancelado. Le avisamos al cliente por email.')
            ->assertSee('Hay 1 turno reservado en este horario');

        expect($carla->fresh()->estaCancelado())->toBeTrue()
            ->and($carla->fresh()->cancelado_por)->toBe(Turno::CANCELADO_POR_NEGOCIO)
            ->and($diego->fresh()->estaCancelado())->toBeFalse();

        Notification::assertSentTo($carla->cliente, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::CANCELADO_POR_NEGOCIO);
        Notification::assertNotSentTo($diego->cliente, TurnoActualizado::class);
    });

    test('"Cancelar todos y avisar" cancela todos los afectados de ese cierre', function () {
        $carla = turnoAfectado($this->ana, 'Carla', '2026-12-25 10:00');
        $diego = turnoAfectado($this->beto, 'Diego', '2026-12-25 11:00');
        $otroDia = turnoAfectado($this->ana, 'Eva', '2026-12-26 10:00');
        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-25', 'fecha_hasta' => '2026-12-25']);

        Livewire::actingAs($this->admin)->test(FeriadosYCierres::class)
            ->call('cancelarTodosLosAfectados', $cierre->id)
            ->assertSee('2 turnos cancelados')
            ->assertDontSee('turnos reservados en este horario');

        expect($carla->fresh()->estaCancelado())->toBeTrue()
            ->and($diego->fresh()->estaCancelado())->toBeTrue()
            ->and($otroDia->fresh()->estaCancelado())->toBeFalse();
    });

    test('no cancela un turno que no está afectado aunque se mande a mano', function () {
        $fuera = turnoAfectado($this->ana, 'Carla', '2026-12-26 10:00');
        $cierre = Bloqueo::create(['fecha_desde' => '2026-12-25', 'fecha_hasta' => '2026-12-25']);

        Livewire::actingAs($this->admin)->test(FeriadosYCierres::class)
            ->call('cancelarTurnoAfectado', $cierre->id, $fuera->id);

        expect($fuera->fresh()->estaCancelado())->toBeFalse();
    });

    test('en Ausencias también puede cancelar los turnos del profesional ausente', function () {
        $carla = turnoAfectado($this->ana, 'Carla', '2026-12-10 10:00');
        $ausencia = Bloqueo::create(['profesional_id' => $this->ana->id, 'fecha_desde' => '2026-12-10', 'fecha_hasta' => '2026-12-10']);

        Livewire::actingAs($this->admin)->test(Ausencias::class)
            ->assertSee('(con Ana)')
            ->call('cancelarTurnoAfectado', $ausencia->id, $carla->id);

        expect($carla->fresh()->estaCancelado())->toBeTrue();
    });
});

describe('el profesional', function () {
    test('ve sus turnos afectados y que tiene que avisar al negocio, pero no puede cancelarlos', function () {
        $carla = turnoAfectado($this->ana, 'Carla', '2026-12-10 10:00');

        $pantalla = Livewire::actingAs($this->ana->user)->test(Ausencias::class)
            ->call('nuevo')->set('fechaDesde', '2026-12-10')->call('guardar')
            ->assertSee('Avisale al negocio para que lo cancele o lo reprograme.')
            ->assertSee('Carla')
            ->assertDontSee('Cancelar y avisar');

        $pantalla->call('cancelarTurnoAfectado', Bloqueo::sole()->id, $carla->id)
            ->call('cancelarTodosLosAfectados', Bloqueo::sole()->id);

        expect($carla->fresh()->estaCancelado())->toBeFalse();
        Notification::assertNothingSent();
    });
});
