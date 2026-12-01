<?php

namespace Database\Factories;

use App\Models\Profesional;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profesional>
 */
class ProfesionalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->profesional(),
            'descripcion' => null,
            'activo' => true,
            'horario_propio' => false,
        ];
    }

    /** Profesional desactivado. */
    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
