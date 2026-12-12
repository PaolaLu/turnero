<?php

namespace App\Services;

use App\Models\Bloqueo;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Turno;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Arma la vista "Columnas" de la Agenda (Sprint 7, HU5, decisión D9): el día con una
 * columna por profesional y una fila por horario.
 *
 * No dibuja nada: calcula, para cada columna, dónde va cada turno y cada zona gris
 * (fuera de horario, cierre del negocio o ausencia), como porcentajes de arriba y de alto.
 * Así la vista solo los ubica con CSS y los turnos que no caen justo en una fila
 * (ej: 10:10) se ven en su lugar exacto.
 */
class GrillaDeAgenda
{
    /** Alto mínimo de una fila: con intervalos de 5 o 10 minutos la grilla quedaría eterna. */
    public const MINUTOS_MINIMOS_POR_FILA = 15;

    /**
     * @param  Collection<int, Profesional>  $profesionales  columnas a mostrar (con su usuario cargado)
     * @param  Collection<int, Turno>  $turnos  turnos del día (los cancelados no ocupan lugar y se ignoran)
     * @param  Collection<int, Bloqueo>  $bloqueos  cierres y ausencias que tocan el día
     * @return array{vacia: bool, filas: list<string>, minutosPorFila: int, horas: list<array{texto: string, top: float}>, columnas: list<array>}
     */
    public function armar(CarbonImmutable $dia, Collection $profesionales, Collection $turnos, Collection $bloqueos): array
    {
        $turnos = $turnos->reject(fn (Turno $t) => $t->estaCancelado());
        $diaSemana = $dia->dayOfWeekIso;

        // Franjas de cada profesional ese día (en minutos desde las 0:00).
        $franjas = $profesionales->mapWithKeys(fn (Profesional $p) => [
            $p->id => $p->franjasDelDia($diaSemana)->map(fn ($f) => [self::minutos($f['apertura']), self::minutos($f['cierre'])]),
        ]);

        // Rango del día: desde la primera apertura hasta el último cierre, y que entren todos los turnos.
        $desde = $franjas->flatten(1)->pluck(0)->min();
        $hasta = $franjas->flatten(1)->pluck(1)->max();
        foreach ($turnos as $turno) {
            $desde = min($desde ?? PHP_INT_MAX, self::minutosDe($turno->inicio));
            $hasta = max($hasta ?? 0, self::minutosDe($turno->fin, $dia));
        }

        $minutosPorFila = max(Negocio::actual()->intervalo_minutos, self::MINUTOS_MINIMOS_POR_FILA);

        if ($desde === null || $hasta === null || $desde >= $hasta || $profesionales->isEmpty()) {
            return ['vacia' => true, 'filas' => [], 'minutosPorFila' => $minutosPorFila, 'horas' => [], 'columnas' => []];
        }

        // Se redondea a horas enteras para que la grilla arranque y termine prolija.
        $desde = intdiv($desde, 60) * 60;
        $hasta = (int) ceil($hasta / 60) * 60;
        $total = $hasta - $desde;

        $porcentaje = fn (int $minutos) => round(($minutos - $desde) / $total * 100, 4);
        $alto = fn (int $inicio, int $fin) => round(($fin - $inicio) / $total * 100, 4);

        $columnas = $profesionales->map(function (Profesional $profesional) use ($dia, $desde, $hasta, $franjas, $turnos, $bloqueos, $porcentaje, $alto) {
            $grises = [];

            // Fuera de horario: los huecos entre $desde y $hasta que no cubre ninguna franja.
            $cursor = $desde;
            foreach ($franjas[$profesional->id]->sortBy(0) as [$apertura, $cierre]) {
                if ($apertura > $cursor) {
                    $grises[] = ['tipo' => 'fuera', 'texto' => 'No atiende', 'top' => $porcentaje($cursor), 'alto' => $alto($cursor, $apertura)];
                }
                $cursor = max($cursor, $cierre);
            }
            if ($cursor < $hasta) {
                $grises[] = ['tipo' => 'fuera', 'texto' => $cursor === $desde ? 'No atiende este día' : 'No atiende', 'top' => $porcentaje($cursor), 'alto' => $alto($cursor, $hasta)];
            }

            // Cierres del negocio (para todos) y ausencias (solo de este profesional), recortados al rango visible.
            foreach ($bloqueos as $bloqueo) {
                if ($bloqueo->profesional_id !== null && $bloqueo->profesional_id !== $profesional->id) {
                    continue;
                }
                $inicio = max($desde, self::minutosDe($bloqueo->inicio(), $dia));
                $fin = min($hasta, self::minutosDe($bloqueo->fin(), $dia));
                if ($inicio >= $fin) {
                    continue;
                }
                $grises[] = [
                    'tipo' => $bloqueo->profesional_id ? 'ausencia' : 'cierre',
                    'texto' => ($bloqueo->profesional_id ? 'Ausente' : 'Cerrado').($bloqueo->motivo ? ': '.$bloqueo->motivo : ''),
                    'top' => $porcentaje($inicio),
                    'alto' => $alto($inicio, $fin),
                ];
            }

            $bloques = $turnos->where('profesional_id', $profesional->id)->map(fn (Turno $turno) => [
                'turno' => $turno,
                'top' => $porcentaje(self::minutosDe($turno->inicio)),
                'alto' => $alto(self::minutosDe($turno->inicio), self::minutosDe($turno->fin, $dia)),
            ])->values()->all();

            return ['profesional' => $profesional, 'grises' => $grises, 'turnos' => $bloques];
        })->values()->all();

        $filas = [];
        for ($m = $desde; $m < $hasta; $m += $minutosPorFila) {
            $filas[] = self::hora($m);
        }

        $horas = [];
        for ($m = $desde; $m < $hasta; $m += 60) {
            $horas[] = ['texto' => self::hora($m), 'top' => $porcentaje($m)];
        }

        return ['vacia' => false, 'filas' => $filas, 'minutosPorFila' => $minutosPorFila, 'horas' => $horas, 'columnas' => $columnas];
    }

    /** "09:30" => 570 */
    private static function minutos(string $hora): int
    {
        [$h, $m] = array_map('intval', explode(':', $hora));

        return $h * 60 + $m;
    }

    /**
     * Minutos desde las 0:00 de $dia. Un momento del día siguiente (ej: un cierre que termina
     * a las 0:00) cuenta como 1440; uno de un día anterior cuenta como 0.
     */
    private static function minutosDe(\DateTimeInterface $momento, ?CarbonImmutable $dia = null): int
    {
        $momento = CarbonImmutable::instance($momento);
        $dia ??= $momento->startOfDay();

        if ($momento->lt($dia->startOfDay())) {
            return 0;
        }
        if ($momento->gte($dia->addDay()->startOfDay())) {
            return 24 * 60;
        }

        return $momento->hour * 60 + $momento->minute;
    }

    private static function hora(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }
}
