<?php

namespace Tests\Unit;

use App\Enums\Movimiento;
use App\Enums\Resultado;
use App\Services\Maquina;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MovimientoTest extends TestCase
{
    public static function enfrentamientos(): array
    {
        return [
            'piedra contra tijera' => [Movimiento::Piedra, Movimiento::Tijera, Resultado::Jugador],
            'tijera contra papel' => [Movimiento::Tijera, Movimiento::Papel, Resultado::Jugador],
            'papel contra piedra' => [Movimiento::Papel, Movimiento::Piedra, Resultado::Jugador],
            'tijera contra piedra' => [Movimiento::Tijera, Movimiento::Piedra, Resultado::Maquina],
            'papel contra tijera' => [Movimiento::Papel, Movimiento::Tijera, Resultado::Maquina],
            'piedra contra papel' => [Movimiento::Piedra, Movimiento::Papel, Resultado::Maquina],
            'piedra empata' => [Movimiento::Piedra, Movimiento::Piedra, Resultado::Empate],
            'papel empata' => [Movimiento::Papel, Movimiento::Papel, Resultado::Empate],
            'tijera empata' => [Movimiento::Tijera, Movimiento::Tijera, Resultado::Empate],
        ];
    }

    #[DataProvider('enfrentamientos')]
    public function test_resultado_de_cada_enfrentamiento(Movimiento $jugador, Movimiento $maquina, Resultado $esperado): void
    {
        $this->assertSame($esperado, $jugador->enfrentar($maquina));
    }

    public function test_cada_movimiento_vence_a_uno_distinto_de_si_mismo(): void
    {
        foreach (Movimiento::cases() as $movimiento) {
            $this->assertNotSame($movimiento, $movimiento->vencea());
        }
    }

    public function test_la_maquina_siempre_elige_un_movimiento_valido(): void
    {
        $maquina = new Maquina();

        for ($i = 0; $i < 50; $i++) {
            $this->assertContains($maquina->elegir()->value, Movimiento::valores());
        }
    }
}
