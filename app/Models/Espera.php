<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una anotación en la lista de espera (Sprint 8, HU2).
 *
 * Un cliente pide que le avisen si se libera un lugar para un servicio en un día completo,
 * con un profesional puntual o con cualquiera (profesional_id null). Ver App\Services\ListaDeEspera.
 */
class Espera extends Model
{
    protected $table = 'esperas';

    protected $fillable = ['cliente_id', 'servicio_id', 'profesional_id', 'fecha', 'avisado_at'];

    protected function casts(): array
    {
        return [
            'fecha' => 'immutable_date',
            'avisado_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    /** @return BelongsTo<Servicio, $this> */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    /** @return BelongsTo<Profesional, $this> */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class);
    }

    /** Anotaciones de hoy en adelante. */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereDate('fecha', '>=', CarbonImmutable::today()->toDateString());
    }

    /** Anotaciones de un día. */
    public function scopeDelDia(Builder $query, \DateTimeInterface $dia): Builder
    {
        return $query->whereDate('fecha', CarbonImmutable::instance($dia)->toDateString());
    }

    /** "Lunes 14/12". */
    public function diaTexto(): string
    {
        return HorarioAtencion::DIAS[$this->fecha->dayOfWeekIso].' '.$this->fecha->format('j/n');
    }

    /** "Ana" o "cualquier profesional". */
    public function conQuienTexto(): string
    {
        return $this->profesional?->nombre() ?? 'cualquier profesional';
    }
}
