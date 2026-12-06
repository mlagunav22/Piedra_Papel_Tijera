<?php

namespace Database\Seeders;

use App\Models\Jugador;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Jugador::updateOrCreate(
            ['nombre' => 'admin'],
            ['password' => 'admin1234', 'rol' => Jugador::ROL_ADMIN]
        );

        Jugador::updateOrCreate(
            ['nombre' => 'ana'],
            ['password' => 'ana12345', 'rol' => Jugador::ROL_JUGADOR]
        );
    }
}
