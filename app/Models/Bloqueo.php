<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un bloqueo de agenda (Sprint 5): feriado, cierre del negocio o ausencia de un profesional.
 *
 * - Sin profesional = cierra todo el negocio. Con profesional = solo a esa persona.
 * - Sin horas = días completos (de fecha_desde a fecha_hasta, inclusive).
 * - Con horas = solo esas horas de un único día.
 *
 * Ver docs/decisiones/0019-feriados-cierres-y-ausencias.md.
 */
class Bloqueo extends Model
{
    protected $table = 'bloqueos';

    protected $fillable = ['profesional_id', 'fecha_desde', 'fecha_hasta', 'hora_desde', 'hora_hasta', 'motivo'];

    /** Qué se bloquea: un día completo, varios días seguidos o unas horas de un día (formularios). */
    public const TIPO_DIA = 'dia';

    public const TIPO_DIAS = 'dias';

    public const TIPO_HORAS = 'horas';

    public const TIPOS = [
        self::TIPO_DIA => 'Un día completo',
        self::TIPO_DIAS => 'Varios días seguidos',
        self::TIPO_HORAS => 'Unas horas de un día',
    ];

    /** Un bloqueo puede durar como mucho un año. */
    public const DIAS_MAXIMOS = 366;

    protected function casts(): array
    {
        return [
            'fecha_desde' => 'immutable_date',
            'fecha_hasta' => 'immutable_date',
        ];
    }

    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class);
    }

    /** Cierres de todo el negocio (feriados, vacaciones del local, inventario...). */
    public function scopeDelNegocio(Builder $query): Builder
    {
        return $query->whereNull('profesional_id');
    }

    /** Bloqueos que le cierran la agenda a este profesional: los del negocio y los suyos. */
    public function scopeQueAfectanA(Builder $query, Profesional $profesional): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('profesional_id')->orWhere('profesional_id', $profesional->id));
    }

    /** Bloqueos que tocan algún día entre $desde y $hasta (inclusive). */
    public function scopeEntreDias(Builder $query, \DateTimeInterface $desde, \DateTimeInterface $hasta): Builder
    {
        return $query->whereDate('fecha_desde', '<=', $hasta)->whereDate('fecha_hasta', '>=', $desde);
    }

    /** Ausencias de profesionales (no cierres del negocio). */
    public function scopeAusencias(Builder $query): Builder
    {
        return $query->whereNotNull('profesional_id');
    }

    /** Bloqueos que todavía no terminaron (terminan hoy o después). */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereDate('fecha_hasta', '>=', CarbonImmutable::today());
    }

    /** Orden para mostrar: el más próximo primero. */
    public function scopeOrdenados(Builder $query): Builder
    {
        return $query->orderBy('fecha_desde')->orderBy('hora_desde')->orderBy('id');
    }

    /** ¿Cierra solo unas horas (y no el día entero)? */
    public function esPorHoras(): bool
    {
        return $this->hora_desde !== null && $this->hora_hasta !== null;
    }

    /** Momento en que empieza el bloqueo. */
    public function inicio(): CarbonImmutable
    {
        return $this->esPorHoras()
            ? $this->fecha_desde->setTimeFromTimeString($this->hora_desde)
            : $this->fecha_desde->startOfDay();
    }

    /** Momento en que termina el bloqueo (sin incluir: un día completo termina a las 0:00 del día siguiente). */
    public function fin(): CarbonImmutable
    {
        return $this->esPorHoras()
            ? $this->fecha_desde->setTimeFromTimeString($this->hora_hasta)
            : $this->fecha_hasta->addDay()->startOfDay();
    }

    /** ¿Se pisa con un horario que va de $inicio a $fin? */
    public function seSuperponeCon(\DateTimeInterface $inicio, \DateTimeInterface $fin): bool
    {
        return $this->inicio()->lt($fin) && $this->fin()->gt($inicio);
    }

    /** Horario dentro de un día, para la Agenda: "todo el día" o "de 14:00 a 18:00". */
    public function horarioTexto(): string
    {
        return $this->esPorHoras()
            ? 'de '.substr($this->hora_desde, 0, 5).' a '.substr($this->hora_hasta, 0, 5)
            : 'todo el día';
    }

    /**
     * Turnos ya reservados (pendientes o confirmados, que todavía no empezaron) que caen en este bloqueo
     * (Sprint 5, HU3). Un cierre del negocio afecta a todos; una ausencia, solo a ese profesional.
     * No se cancelan solos: el admin decide con "Cancelar y avisar".
     *
     * @return Collection<int, Turno>
     */
    public function turnosAfectados(): Collection
    {
        return Turno::query()
            ->activos()
            ->futuros()
            ->seSuperponenCon($this->inicio(), $this->fin())
            ->when($this->profesional_id, fn ($q) => $q->where('profesional_id', $this->profesional_id))
            ->with('cliente', 'servicio', 'profesional.user')
            ->orderBy('inicio')
            ->get();
    }

    /** Texto corto para listas y para la vidriera: "Jueves 25/12", "Del 2/1 al 15/1", "Lunes 7/12 de 14:00 a 18:00". */
    public function cuandoTexto(): string
    {
        $dia = fn (CarbonImmutable $d) => HorarioAtencion::DIAS[$d->dayOfWeekIso].' '.$d->format('j/n');

        if ($this->esPorHoras()) {
            return $dia($this->fecha_desde).' de '.substr($this->hora_desde, 0, 5).' a '.substr($this->hora_hasta, 0, 5);
        }

        if ($this->fecha_desde->equalTo($this->fecha_hasta)) {
            return $dia($this->fecha_desde);
        }

        return 'Del '.$dia($this->fecha_desde).' al '.$dia($this->fecha_hasta);
    }
}
