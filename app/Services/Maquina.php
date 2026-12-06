<?php

namespace App\Services;

use App\Enums\Movimiento;

class Maquina
{
    public function elegir(): Movimiento
    {
        $opciones = Movimiento::cases();

        return $opciones[random_int(0, count($opciones) - 1)];
    }
}
