<?php

namespace App\Enums;

enum Resultado: string
{
    case Jugador = 'jugador';
    case Maquina = 'maquina';
    case Empate = 'empate';
}
