<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una franja del horario propio de un profesional (1 = lunes ... 7 = domingo).
 *
 * Solo se usa si el profesional tiene horario_propio; si no, atiende en el horario del negocio.
 */
class HorarioProfesional extends Model
{
    protected $table = 'horarios_profesional';

    protected $fillable = ['dia_semana', 'apertura', 'cierre'];

    protected function casts(): array
    {
        return ['dia_semana' => 'integer'];
    }

    /** @return BelongsTo<Profesional, $this> */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class);
    }
}
