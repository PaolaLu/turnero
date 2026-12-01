<?php

use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Services\Disponibilidad;
use Carbon\CarbonImmutable;

// Sprint 3, HU2: cálculo de horarios libres.
// "Ahora" es el lunes 7/12/2026 a las 08:00. El negocio atiende lunes de 9 a 13 y de 16 a 20.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 30]);
    HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '09:00', 'cierre' => '13:00']);
    HorarioAtencion::create(['dia_semana' => 1, 'apertura' => '16:00', 'cierre' => '20:00']);

    $this->servicio = Servicio::factory()->create(['duracion_minutos' => 60]);
    $this->ana = Profesional::factory()->create();
    $this->ana->servicios()->attach($this->servicio);
});

/** Horarios como texto "HH:MM" para comparar fácil. */
function horas($horarios): array
{
    return collect($horarios)->map(fn ($h) => (is_array($h) ? $h['inicio'] : $h)->format('H:i'))->all();
}

function lunes(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-07');
}

test('ofrece horarios en las dos franjas, cada 30 minutos, y el servicio entra entero', function () {
    $libres = (new Disponibilidad)->horariosLibres($this->servicio, $this->ana, lunes());

    // Servicio de 1 hora: el último de la mañana es 12:00 (termina 13:00), nunca 12:30.
    expect(horas($libres))->toBe([
        '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00',
        '16:00', '16:30', '17:00', '17:30', '18:00', '18:30', '19:00',
    ]);
});

test('el intervalo cambia los horarios ofrecidos', function () {
    Negocio::query()->update(['intervalo_minutos' => 60]);

    $libres = (new Disponibilidad(Negocio::query()->first()))->horariosLibres($this->servicio, $this->ana, lunes());

    expect(horas($libres))->toBe(['09:00', '10:00', '11:00', '12:00', '16:00', '17:00', '18:00', '19:00']);
});

test('un día sin atención no tiene horarios', function () {
    $martes = lunes()->addDay();

    expect((new Disponibilidad)->horariosLibres($this->servicio, $this->ana, $martes))->toBeEmpty();
});

test('un turno ocupado saca los horarios que se pisan con él', function () {
    Turno::factory()->for($this->ana)->el('2026-12-07 10:00', 60)->create();

    $libres = horas((new Disponibilidad)->horariosLibres($this->servicio, $this->ana, lunes()));

    // 9:30 terminaría 10:30 y 10:30 empieza antes de las 11: se pisan. 9:00 y 11:00 quedan.
    expect($libres)->toContain('09:00', '11:00')
        ->not->toContain('09:30', '10:00', '10:30');
});

test('un turno pendiente también ocupa, uno cancelado no', function () {
    Turno::factory()->for($this->ana)->el('2026-12-07 09:00', 60)->pendiente()->create();
    Turno::factory()->for($this->ana)->el('2026-12-07 16:00', 60)->cancelado()->create();

    $libres = horas((new Disponibilidad)->horariosLibres($this->servicio, $this->ana, lunes()));

    expect($libres)->not->toContain('09:00')->toContain('16:00');
});

test('los turnos de otro profesional no ocupan a este', function () {
    Turno::factory()->el('2026-12-07 09:00', 60)->create();

    expect(horas((new Disponibilidad)->horariosLibres($this->servicio, $this->ana, lunes())))->toContain('09:00');
});

test('respeta la anticipación mínima', function () {
    Negocio::query()->update(['anticipacion_minima_horas' => 2]);
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:10'));

    $libres = horas((new Disponibilidad(Negocio::query()->first()))->horariosLibres($this->servicio, $this->ana, lunes()));

    // Ahora 9:10 + 2 h = 11:10: el primero es 11:30.
    expect($libres[0])->toBe('11:30');
});

test('no ofrece días pasados ni más allá de los días máximos', function () {
    Negocio::query()->update(['dias_maximos' => 7]);
    $disponibilidad = new Disponibilidad(Negocio::query()->first());

    expect($disponibilidad->horariosLibres($this->servicio, $this->ana, lunes()->subWeek()))->toBeEmpty()
        ->and($disponibilidad->horariosLibres($this->servicio, $this->ana, lunes()->addWeek()))->not->toBeEmpty()
        ->and($disponibilidad->horariosLibres($this->servicio, $this->ana, lunes()->addWeeks(2)))->toBeEmpty();
});

test('usa el horario propio del profesional, recortado al del negocio', function () {
    $this->ana->update(['horario_propio' => true]);
    $this->ana->horarios()->create(['dia_semana' => 1, 'apertura' => '11:00', 'cierre' => '14:00']);

    $libres = horas((new Disponibilidad)->horariosLibres($this->servicio, $this->ana, lunes()));

    expect($libres)->toBe(['11:00', '11:30', '12:00']);
});

test('días disponibles: solo los que tienen algún horario libre', function () {
    Negocio::query()->update(['dias_maximos' => 14]);

    $dias = (new Disponibilidad(Negocio::query()->first()))->diasDisponibles($this->servicio, $this->ana)
        ->map->toDateString()->all();

    // Solo se atiende los lunes: hoy, el 14 y el 21 (14 días después).
    expect($dias)->toBe(['2026-12-07', '2026-12-14', '2026-12-21']);
});

test('un profesional inactivo o un servicio inactivo no tienen horarios', function () {
    $disponibilidad = new Disponibilidad;
    expect($disponibilidad->profesionalesPara($this->servicio))->toHaveCount(1);

    $this->ana->update(['activo' => false]);
    expect((new Disponibilidad)->profesionalesPara($this->servicio))->toBeEmpty();

    $this->ana->update(['activo' => true]);
    $this->servicio->update(['activo' => false]);
    expect((new Disponibilidad)->profesionalesPara($this->servicio->fresh()))->toBeEmpty();
});

describe('Cualquiera', function () {
    beforeEach(function () {
        $this->beto = Profesional::factory()->create();
        $this->beto->servicios()->attach($this->servicio);
    });

    test('une los horarios de todos y dice quién está libre', function () {
        Turno::factory()->for($this->ana)->el('2026-12-07 09:00', 60)->create();
        Turno::factory()->for($this->beto)->el('2026-12-07 09:00', 60)->create();
        Turno::factory()->for($this->ana)->el('2026-12-07 11:00', 60)->create();

        $libres = (new Disponibilidad)->horariosLibresCualquiera($this->servicio, lunes());
        $once = collect($libres)->firstWhere(fn ($h) => $h['inicio']->format('H:i') === '11:00');

        expect(horas($libres))->not->toContain('09:00')->toContain('10:00', '11:00')
            ->and($once['profesionales']->pluck('id')->all())->toBe([$this->beto->id]);
    });

    test('asigna al profesional con menos turnos ese día', function () {
        Turno::factory()->for($this->ana)->el('2026-12-07 16:00', 60)->create();

        $elegido = (new Disponibilidad)->elegirProfesional($this->servicio, CarbonImmutable::parse('2026-12-07 10:00'));

        expect($elegido->id)->toBe($this->beto->id);
    });

    test('si empatan, asigna al que se cargó primero; si nadie está libre, a nadie', function () {
        $diez = CarbonImmutable::parse('2026-12-07 10:00');

        expect((new Disponibilidad)->elegirProfesional($this->servicio, $diez)->id)->toBe($this->ana->id);

        Turno::factory()->for($this->ana)->el('2026-12-07 10:00', 60)->create();
        Turno::factory()->for($this->beto)->el('2026-12-07 10:00', 60)->create();

        expect((new Disponibilidad)->elegirProfesional($this->servicio, $diez))->toBeNull();
    });
});
