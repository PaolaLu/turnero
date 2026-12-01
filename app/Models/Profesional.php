<?php

namespace App\Models;

use Database\Factories\ProfesionalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Perfil de una persona que atiende turnos.
 *
 * Está vinculado a un usuario con rol profesional, o al admin si también atiende.
 * El nombre y el email son los del usuario.
 */
class Profesional extends Model
{
    /** @use HasFactory<ProfesionalFactory> */
    use HasFactory;

    protected $table = 'profesionales';

    /** Valores por defecto (los mismos que en la migración). */
    protected $attributes = ['activo' => true, 'horario_propio' => false];

    protected $fillable = ['descripcion', 'activo', 'horario_propio'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'horario_propio' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Servicios que hace este profesional.
     *
     * @return BelongsToMany<Servicio, $this>
     */
    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'profesional_servicio');
    }

    /**
     * Turnos que atiende este profesional (de todos los estados).
     *
     * @return HasMany<Turno, $this>
     */
    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class);
    }

    /** Solo los profesionales activos. */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /** Nombre para mostrar (el del usuario). */
    public function nombre(): string
    {
        return $this->user->name;
    }

    /** ¿Es el perfil del admin ("Yo también atiendo")? */
    public function esDelAdmin(): bool
    {
        return $this->user->isAdmin();
    }

    /**
     * Franjas del horario propio (solo cuentan si horario_propio es true).
     *
     * @return HasMany<HorarioProfesional, $this>
     */
    public function horarios(): HasMany
    {
        return $this->hasMany(HorarioProfesional::class)->orderBy('dia_semana')->orderBy('apertura');
    }

    /**
     * Franjas en las que este profesional atiende un día (1 = lunes ... 7 = domingo),
     * ordenadas, como ['apertura' => '09:00', 'cierre' => '13:00'].
     *
     * - Sin horario propio: las franjas del negocio.
     * - Con horario propio: sus franjas, recortadas al horario del negocio. Así, si después
     *   el negocio achica su horario, el profesional nunca queda atendiendo con el local cerrado.
     *
     * Es la base para calcular los turnos disponibles (Sprint 3).
     *
     * @return Collection<int, array{apertura: string, cierre: string}>
     */
    public function franjasDelDia(int $dia): Collection
    {
        $delNegocio = self::aFranjas(HorarioAtencion::where('dia_semana', $dia)->orderBy('apertura')->get());

        if (! $this->horario_propio) {
            return $delNegocio;
        }

        $propias = self::aFranjas($this->horarios()->where('dia_semana', $dia)->get());

        // Intersección de cada franja propia con cada franja del negocio.
        return $propias->flatMap(fn ($propia) => $delNegocio->map(fn ($negocio) => [
            'apertura' => max($propia['apertura'], $negocio['apertura']),
            'cierre' => min($propia['cierre'], $negocio['cierre']),
        ]))->filter(fn ($f) => $f['apertura'] < $f['cierre'])->sortBy('apertura')->values();
    }

    /**
     * Pasa registros de franjas a arrays con horas "HH:MM".
     *
     * @return Collection<int, array{apertura: string, cierre: string}>
     */
    private static function aFranjas(iterable $registros): Collection
    {
        return collect($registros)->map(fn ($r) => [
            'apertura' => substr($r->apertura, 0, 5),
            'cierre' => substr($r->cierre, 0, 5),
        ])->values();
    }
}
