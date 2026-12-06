<?php

namespace Database\Factories;

use App\Models\Jugador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jugador>
 */
class JugadorFactory extends Factory
{
    protected $model = Jugador::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->userName(),
            'password' => 'secreto123',
            'rol' => Jugador::ROL_JUGADOR,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['rol' => Jugador::ROL_ADMIN]);
    }
}
