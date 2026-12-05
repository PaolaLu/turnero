<?php

namespace App\Services;

use App\Models\Bloqueo;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Calcula los horarios libres para reservar un servicio (Sprint 3, HU2).
 *
 * Un horario está libre para un profesional si:
 * - el servicio entero entra dentro de una de sus franjas de ese día (Profesional::franjasDelDia),
 * - no se pisa con otro turno suyo pendiente o confirmado,
 * - no cae en un feriado, cierre del negocio o ausencia suya (Sprint 5, tabla bloqueos),
 * - empieza después de "ahora + anticipación mínima",
 * - y el día no pasa de "hoy + días máximos".
 *
 * Los horarios se ofrecen cada "intervalo" minutos contando desde el inicio de cada franja
 * (franja 9:00 a 13:00, cada 15 min: 9:00, 9:15, 9:30...).
 *
 * Guarda en memoria franjas y turnos mientras dura el objeto: crear uno nuevo por pedido.
 */
class Disponibilidad
{
    private Negocio $negocio;

    /** @var array<string, Collection> franjas por "profesional|día de la semana" */
    private array $franjas = [];

    /** @var array<int, Collection<int, Turno>> turnos que ocupan horario, por profesional */
    private array $ocupados = [];

    /** @var array<int, Collection<int, Bloqueo>> feriados, cierres y ausencias, por profesional */
    private array $bloqueos = [];

    /** Turno que no cuenta como ocupado (el que se está reprogramando, Sprint 5 HU4). */
    private ?int $sinContarId = null;

    public function __construct(?Negocio $negocio = null)
    {
        $this->negocio = $negocio ?? Negocio::actual();
    }

    /**
     * Calcula como si este turno no existiera: al reprogramarlo, su propio horario no lo bloquea
     * (por ejemplo, para correrlo 15 minutos). Llamar antes de pedir horarios.
     */
    public function sinContar(Turno $turno): static
    {
        $this->sinContarId = $turno->id;
        $this->ocupados = [];

        return $this;
    }

    /** Primer día en que se puede reservar (hoy). */
    public function primerDia(): CarbonImmutable
    {
        return CarbonImmutable::today();
    }

    /** Último día en que se puede reservar (hoy + días máximos). */
    public function ultimoDia(): CarbonImmutable
    {
        return $this->primerDia()->addDays($this->negocio->dias_maximos);
    }

    /** Hora más temprana en la que puede empezar un turno nuevo. */
    public function inicioMinimo(): CarbonImmutable
    {
        return CarbonImmutable::now()->addHours($this->negocio->anticipacion_minima_horas);
    }

    /**
     * Profesionales activos que hacen el servicio (ninguno si el servicio está inactivo).
     *
     * @return Collection<int, Profesional>
     */
    public function profesionalesPara(Servicio $servicio): Collection
    {
        if (! $servicio->activo) {
            return collect();
        }

        return $servicio->profesionales()->activos()->with('user')->orderBy('profesionales.id')->get();
    }

    /**
     * Horarios libres de un profesional para el servicio en una fecha, ordenados.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public function horariosLibres(Servicio $servicio, Profesional $profesional, CarbonInterface $fecha): Collection
    {
        $dia = CarbonImmutable::instance($fecha)->startOfDay();

        if ($dia->lt($this->primerDia()) || $dia->gt($this->ultimoDia())) {
            return collect();
        }

        $duracion = $servicio->duracion_minutos;
        $minimo = $this->inicioMinimo();
        $ocupados = $this->ocupadosDe($profesional);
        $bloqueos = $this->bloqueosDe($profesional)
            ->filter(fn (Bloqueo $b) => $b->seSuperponeCon($dia, $dia->addDay()));
        $libres = collect();

        foreach ($this->franjasDe($profesional, $dia->dayOfWeekIso) as $franja) {
            $cierre = $dia->setTimeFromTimeString($franja['cierre']);

            for ($inicio = $dia->setTimeFromTimeString($franja['apertura']);
                $inicio->addMinutes($duracion)->lte($cierre);
                $inicio = $inicio->addMinutes($this->negocio->intervalo_minutos)) {
                $fin = $inicio->addMinutes($duracion);

                if ($inicio->lt($minimo)) {
                    continue;
                }

                // ¿Se pisa con algún turno? (empieza antes de que termine y termina después de que empiece)
                $pisado = $ocupados->contains(fn (Turno $t) => $t->inicio->lt($fin) && $t->fin->gt($inicio));

                // ¿Cae en un feriado, cierre o ausencia? (mismo criterio que los turnos)
                $bloqueado = $bloqueos->contains(fn (Bloqueo $b) => $b->seSuperponeCon($inicio, $fin));

                if (! $pisado && ! $bloqueado) {
                    $libres->push($inicio);
                }
            }
        }

        return $libres->unique(fn ($h) => $h->format('H:i'))->sortBy(fn ($h) => $h->timestamp)->values();
    }

    /**
     * Horarios libres con "Cualquiera": la unión de los de todos los profesionales del servicio.
     * Cada horario trae qué profesionales están libres en ese momento.
     *
     * @return Collection<int, array{inicio: CarbonImmutable, profesionales: Collection<int, Profesional>}>
     */
    public function horariosLibresCualquiera(Servicio $servicio, CarbonInterface $fecha): Collection
    {
        $porHora = [];

        foreach ($this->profesionalesPara($servicio) as $profesional) {
            foreach ($this->horariosLibres($servicio, $profesional, $fecha) as $inicio) {
                $clave = $inicio->format('H:i');
                $porHora[$clave] ??= ['inicio' => $inicio, 'profesionales' => collect()];
                $porHora[$clave]['profesionales']->push($profesional);
            }
        }

        ksort($porHora);

        return collect(array_values($porHora));
    }

    /**
     * Días (desde hoy hasta el último día permitido) que tienen al menos un horario libre.
     * Sin profesional = "Cualquiera".
     *
     * @return Collection<int, CarbonImmutable>
     */
    public function diasDisponibles(Servicio $servicio, ?Profesional $profesional = null): Collection
    {
        $profesionales = $profesional ? collect([$profesional]) : $this->profesionalesPara($servicio);
        $dias = collect();

        for ($dia = $this->primerDia(); $dia->lte($this->ultimoDia()); $dia = $dia->addDay()) {
            if ($profesionales->contains(fn ($p) => $this->horariosLibres($servicio, $p, $dia)->isNotEmpty())) {
                $dias->push($dia);
            }
        }

        return $dias;
    }

    /** ¿El profesional puede atender este servicio exactamente a esa hora? */
    public function estaLibre(Servicio $servicio, Profesional $profesional, CarbonInterface $inicio): bool
    {
        return $this->horariosLibres($servicio, $profesional, $inicio)
            ->contains(fn ($h) => $h->equalTo($inicio));
    }

    /**
     * Para "Cualquiera": entre los profesionales libres a esa hora, el que tiene menos turnos
     * ese día (así se reparte el trabajo). Si empatan, el que se cargó primero.
     */
    public function elegirProfesional(Servicio $servicio, CarbonInterface $inicio): ?Profesional
    {
        $libres = $this->profesionalesPara($servicio)
            ->filter(fn ($p) => $this->estaLibre($servicio, $p, $inicio));

        $dia = CarbonImmutable::instance($inicio)->startOfDay();

        return $libres->sortBy(fn (Profesional $p) => [
            $this->ocupadosDe($p)->filter(fn (Turno $t) => $t->inicio->isSameDay($dia))->count(),
            $p->id,
        ])->first();
    }

    /** Franjas del profesional para un día de la semana (guardadas en memoria). */
    private function franjasDe(Profesional $profesional, int $diaSemana): Collection
    {
        return $this->franjas[$profesional->id.'|'.$diaSemana] ??= $profesional->franjasDelDia($diaSemana);
    }

    /**
     * Turnos pendientes o confirmados del profesional entre hoy y el último día permitido.
     * Una sola consulta por profesional.
     */
    private function ocupadosDe(Profesional $profesional): Collection
    {
        return $this->ocupados[$profesional->id] ??= Turno::query()
            ->where('profesional_id', $profesional->id)
            ->activos()
            ->seSuperponenCon($this->primerDia(), $this->ultimoDia()->addDay())
            ->when($this->sinContarId, fn ($q) => $q->whereKeyNot($this->sinContarId))
            ->get(['id', 'inicio', 'fin']);
    }

    /**
     * Feriados, cierres del negocio y ausencias del profesional entre hoy y el último día permitido.
     * Una sola consulta por profesional.
     */
    private function bloqueosDe(Profesional $profesional): Collection
    {
        return $this->bloqueos[$profesional->id] ??= Bloqueo::query()
            ->queAfectanA($profesional)
            ->entreDias($this->primerDia(), $this->ultimoDia())
            ->get();
    }
}
