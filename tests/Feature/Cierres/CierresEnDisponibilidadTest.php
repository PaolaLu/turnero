<?php

use App\Exceptions\ReservaRechazada;
use App\Models\Bloqueo;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use App\Services\Disponibilidad;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;

// Sprint 5, HU1: los feriados y cierres sacan horarios de la reserva.
// "Ahora" es el lunes 7/12/2026 a las 08:00. El negocio atiende lunes y martes de 9 a 13 y de 16 a 20.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create(['nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60]);
    foreach ([1, 2] as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '13:00']);
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '16:00', 'cierre' => '20:00']);
    }

    $this->servicio = Servicio::factory()->create(['duracion_minutos' => 60]);
    $this->ana = Profesional::factory()->create();
    $this->ana->servicios()->attach($this->servicio);
});

function horasLibres(Servicio $servicio, Profesional $profesional, string $dia): array
{
    return (new Disponibilidad)->horariosLibres($servicio, $profesional, CarbonImmutable::parse($dia))
        ->map->format('H:i')->all();
}

test('un día completo cerrado no tiene horarios ni aparece en los días disponibles', function () {
    Bloqueo::create(['fecha_desde' => '2026-12-08', 'fecha_hasta' => '2026-12-08', 'motivo' => 'Feriado']);

    expect(horasLibres($this->servicio, $this->ana, '2026-12-08'))->toBeEmpty()
        ->and(horasLibres($this->servicio, $this->ana, '2026-12-07'))->not->toBeEmpty();

    $dias = (new Disponibilidad)->diasDisponibles($this->servicio)->map->toDateString();
    expect($dias)->toContain('2026-12-07')->not->toContain('2026-12-08');
});

test('varios días seguidos cierran todos esos días', function () {
    Bloqueo::create(['fecha_desde' => '2026-12-14', 'fecha_hasta' => '2026-12-22']);

    expect(horasLibres($this->servicio, $this->ana, '2026-12-14'))->toBeEmpty()
        ->and(horasLibres($this->servicio, $this->ana, '2026-12-15'))->toBeEmpty()
        ->and(horasLibres($this->servicio, $this->ana, '2026-12-21'))->toBeEmpty()
        ->and(horasLibres($this->servicio, $this->ana, '2026-12-22'))->toBeEmpty()
        ->and(horasLibres($this->servicio, $this->ana, '2026-12-28'))->not->toBeEmpty();
});

test('unas horas cerradas sacan solo los turnos que se pisan', function () {
    Bloqueo::create(['fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07', 'hora_desde' => '11:30', 'hora_hasta' => '17:00']);

    // 11:00 terminaría 12:00 y el cierre empieza 11:30: se pisa. 17:00 empieza justo cuando termina.
    expect(horasLibres($this->servicio, $this->ana, '2026-12-07'))
        ->toBe(['09:00', '10:00', '17:00', '18:00', '19:00']);
});

test('el cierre del negocio también afecta a "Cualquiera"', function () {
    $beto = Profesional::factory()->create();
    $beto->servicios()->attach($this->servicio);
    Bloqueo::create(['fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07']);

    expect((new Disponibilidad)->horariosLibresCualquiera($this->servicio, CarbonImmutable::parse('2026-12-07')))->toBeEmpty();
});

test('la ausencia de otro profesional no cierra a este', function () {
    $beto = Profesional::factory()->create();
    Bloqueo::create(['profesional_id' => $beto->id, 'fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07']);

    expect(horasLibres($this->servicio, $this->ana, '2026-12-07'))->not->toBeEmpty();
});

test('no se puede reservar en un horario cerrado aunque se mande a mano', function () {
    Bloqueo::create(['fecha_desde' => '2026-12-07', 'fecha_hasta' => '2026-12-07', 'hora_desde' => '09:00', 'hora_hasta' => '13:00']);
    $cliente = User::factory()->create();

    expect(fn () => app(ReservaDeTurnos::class)->reservar($cliente, $this->servicio, $this->ana, CarbonImmutable::parse('2026-12-07 10:00')))
        ->toThrow(ReservaRechazada::class);
});
