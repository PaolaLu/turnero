<?php

namespace App\Models;

use Database\Factories\ServicioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Un servicio que ofrece el negocio, con su duración y (opcionalmente) su precio.
 *
 * Los servicios no se borran: se desactivan. Uno inactivo no se ofrece para reservar.
 */
class Servicio extends Model
{
    /** @use HasFactory<ServicioFactory> */
    use HasFactory;

    protected $table = 'servicios';

    protected $fillable = ['nombre', 'descripcion', 'duracion_minutos', 'precio', 'activo', 'orden'];

    /** Límites de la duración, en minutos (de 5 en 5). */
    public const DURACION_MINIMA = 5;

    public const DURACION_MAXIMA = 480;

    protected function casts(): array
    {
        return [
            'duracion_minutos' => 'integer',
            'precio' => 'decimal:2',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /**
     * Profesionales que hacen este servicio.
     *
     * @return BelongsToMany<Profesional, $this>
     */
    public function profesionales(): BelongsToMany
    {
        return $this->belongsToMany(Profesional::class, 'profesional_servicio');
    }

    /** Solo los servicios activos. */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Servicios que se pueden ofrecer al público: activos y con al menos un profesional activo que los haga.
     * (Un servicio que no hace nadie no se muestra en la vidriera ni se va a poder reservar.)
     */
    public function scopeOfrecidos(Builder $query): Builder
    {
        return $query->activos()->whereHas('profesionales', fn ($q) => $q->where('activo', true));
    }

    /** En el orden elegido por el admin. */
    public function scopeOrdenados(Builder $query): Builder
    {
        return $query->orderBy('orden')->orderBy('id');
    }

    /**
     * Duración legible: "45 min", "1 h", "1 h 30 min".
     */
    public function duracionTexto(): string
    {
        $horas = intdiv($this->duracion_minutos, 60);
        $minutos = $this->duracion_minutos % 60;

        return match (true) {
            $horas === 0 => "{$minutos} min",
            $minutos === 0 => "{$horas} h",
            default => "{$horas} h {$minutos} min",
        };
    }

    /**
     * Precio en formato argentino: "$ 8.000" o "$ 1.250,50". Null si no tiene precio.
     */
    public function precioTexto(): ?string
    {
        return self::formatearPrecio($this->precio);
    }

    /** Formatea un precio como "$ 8.000" (también lo usa Turno). Null si no hay precio. */
    public static function formatearPrecio(string|float|int|null $precio): ?string
    {
        if ($precio === null) {
            return null;
        }

        $valor = (float) $precio;
        $decimales = fmod($valor, 1.0) == 0.0 ? 0 : 2;

        return '$ '.number_format($valor, $decimales, ',', '.');
    }
}
