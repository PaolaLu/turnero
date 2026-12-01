<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Usuario del turnero (admin, profesional o cliente).
 *
 * Implementa MustVerifyEmail: al registrarse se envía un email de verificación
 * y las rutas con el middleware "verified" quedan bloqueadas hasta confirmarlo.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Campos que se pueden asignar en masa.
     *
     * "role" NO está a propósito: así nadie puede darse otro rol mandando
     * un campo extra en un formulario. El rol se asigna explícitamente.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /**
     * ¿El usuario tiene alguno de estos roles?
     */
    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isProfesional(): bool
    {
        return $this->role === Role::Profesional;
    }

    public function isCliente(): bool
    {
        return $this->role === Role::Cliente;
    }

    /**
     * Turnos que reservó este usuario como cliente.
     *
     * @return HasMany<Turno, $this>
     */
    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class, 'cliente_id');
    }

    /**
     * Perfil de profesional (si atiende turnos). El admin también puede tener uno.
     *
     * @return HasOne<Profesional, $this>
     */
    public function profesional(): HasOne
    {
        return $this->hasOne(Profesional::class);
    }

    /**
     * ¿Puede ingresar al sistema? Un profesional desactivado por el admin, no.
     * (El admin siempre puede, aunque haya desactivado su propio perfil de profesional.)
     */
    public function puedeIngresar(): bool
    {
        return ! ($this->isProfesional() && $this->profesional && ! $this->profesional->activo);
    }
}
