<?php

namespace Database\Factories;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Servicio>
 */
class ServicioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(2, true),
            'descripcion' => null,
            'duracion_minutos' => fake()->randomElement([15, 30, 45, 60, 90]),
            'precio' => fake()->randomElement([null, 5000, 8000, 12500]),
            'activo' => true,
            'orden' => 0,
        ];
    }

    /** Servicio desactivado. */
    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
