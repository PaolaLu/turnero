<?php

namespace App\Models;

use Database\Factories\ProfesionalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    protected $fillable = ['descripcion', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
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
}
