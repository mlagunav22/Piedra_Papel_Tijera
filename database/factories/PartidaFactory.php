<?php

namespace Database\Factories;

use App\Models\Jugador;
use App\Models\Partida;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partida>
 */
class PartidaFactory extends Factory
{
    protected $model = Partida::class;

    public function definition(): array
    {
        return [
            'jugador_id' => Jugador::factory(),
            'mejor_de' => 3,
            'estado' => Partida::EN_CURSO,
        ];
    }

    public function ganadaPor(string $ganador): static
    {
        return $this->state(fn () => ['estado' => Partida::FINALIZADA, 'ganador' => $ganador]);
    }
}
