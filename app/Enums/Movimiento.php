<?php

namespace App\Enums;

enum Movimiento: string
{
    case Piedra = 'piedra';
    case Papel = 'papel';
    case Tijera = 'tijera';

    public function vencea(): self
    {
        return match ($this) {
            self::Piedra => self::Tijera,
            self::Papel => self::Piedra,
            self::Tijera => self::Papel,
        };
    }

    public function enfrentar(self $otro): Resultado
    {
        if ($this === $otro) {
            return Resultado::Empate;
        }

        return $this->vencea() === $otro ? Resultado::Jugador : Resultado::Maquina;
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
