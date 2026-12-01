<?php

namespace Database\Factories;

use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Turno>
 */
class TurnoFactory extends Factory
{
    public function definition(): array
    {
        $inicio = CarbonImmutable::now()->addDay()->setTime(10, 0);

        return [
            'cliente_id' => User::factory(),
            'profesional_id' => Profesional::factory(),
            'servicio_id' => Servicio::factory(),
            'inicio' => $inicio,
            'fin' => $inicio->addMinutes(30),
            'duracion_minutos' => 30,
            'precio' => null,
            'estado' => Turno::CONFIRMADO,
        ];
    }

    /** Turno en un horario dado ("2026-12-07 10:00") con una duración en minutos. */
    public function el(string $inicio, int $minutos = 30): static
    {
        $desde = CarbonImmutable::parse($inicio);

        return $this->state(fn () => [
            'inicio' => $desde,
            'fin' => $desde->addMinutes($minutos),
            'duracion_minutos' => $minutos,
        ]);
    }

    public function pendiente(): static
    {
        return $this->state(fn () => ['estado' => Turno::PENDIENTE]);
    }

    public function cancelado(): static
    {
        return $this->state(fn () => [
            'estado' => Turno::CANCELADO,
            'cancelado_por' => Turno::CANCELADO_POR_CLIENTE,
            'cancelado_at' => now(),
        ]);
    }
}
