<?php

namespace Tests\Feature;

use App\Enums\Movimiento;
use App\Models\Jugador;
use App\Models\Partida;
use App\Services\Maquina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PartidaTest extends TestCase
{
    use RefreshDatabase;

    private function maquinaQueElige(Movimiento ...$secuencia): void
    {
        $this->app->instance(Maquina::class, new class($secuencia) extends Maquina {
            public function __construct(private array $secuencia)
            {
            }

            public function elegir(): Movimiento
            {
                return array_shift($this->secuencia) ?? Movimiento::Piedra;
            }
        });
    }

    private function jugadorIdentificado(): Jugador
    {
        $jugador = Jugador::factory()->create();
        Sanctum::actingAs($jugador);

        return $jugador;
    }

    public function test_hay_que_estar_identificado_para_jugar(): void
    {
        $this->postJson('/api/partidas')->assertUnauthorized();
        $this->getJson('/api/partidas')->assertUnauthorized();
    }

    public function test_se_crea_una_partida_al_mejor_de_tres_por_defecto(): void
    {
        $this->jugadorIdentificado();

        $this->postJson('/api/partidas')
            ->assertCreated()
            ->assertJsonPath('data.mejor_de', 3)
            ->assertJsonPath('data.estado', 'en_curso')
            ->assertJsonPath('data.marcador.jugador', 0)
            ->assertJsonPath('data.marcador.maquina', 0);
    }

    public function test_solo_se_admiten_mejor_de_1_3_5_o_7(): void
    {
        $this->jugadorIdentificado();

        $this->postJson('/api/partidas', ['mejor_de' => 5])->assertCreated()->assertJsonPath('data.mejor_de', 5);
        $this->postJson('/api/partidas', ['mejor_de' => 4])->assertUnprocessable()->assertJsonValidationErrors('mejor_de');
    }

    public function test_una_ronda_ganada_suma_al_marcador(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->create();
        $this->maquinaQueElige(Movimiento::Tijera);

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'piedra'])
            ->assertOk()
            ->assertJsonPath('ronda.jugador', 'piedra')
            ->assertJsonPath('ronda.maquina', 'tijera')
            ->assertJsonPath('ronda.resultado', 'jugador')
            ->assertJsonPath('partida.marcador.jugador', 1)
            ->assertJsonPath('partida.estado', 'en_curso');
    }

    public function test_un_empate_no_cuenta_para_nadie(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->create();
        $this->maquinaQueElige(Movimiento::Papel);

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'papel'])
            ->assertOk()
            ->assertJsonPath('ronda.resultado', 'empate')
            ->assertJsonPath('partida.marcador.jugador', 0)
            ->assertJsonPath('partida.marcador.maquina', 0);
    }

    public function test_el_jugador_gana_la_partida_al_llegar_a_las_victorias_necesarias(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->create(['mejor_de' => 3]);
        $this->maquinaQueElige(Movimiento::Tijera, Movimiento::Piedra);

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'piedra'])
            ->assertJsonPath('partida.estado', 'en_curso');

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'papel'])
            ->assertOk()
            ->assertJsonPath('partida.estado', 'finalizada')
            ->assertJsonPath('partida.ganador', 'jugador')
            ->assertJsonPath('partida.marcador.jugador', 2);
    }

    public function test_la_maquina_puede_ganar_la_partida(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->create(['mejor_de' => 1]);
        $this->maquinaQueElige(Movimiento::Papel);

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'piedra'])
            ->assertOk()
            ->assertJsonPath('partida.estado', 'finalizada')
            ->assertJsonPath('partida.ganador', 'maquina');
    }

    public function test_no_se_puede_jugar_en_una_partida_terminada(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->ganadaPor('jugador')->create();

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'piedra'])
            ->assertStatus(409);

        $this->assertDatabaseCount('rondas', 0);
    }

    public function test_el_movimiento_es_obligatorio_y_debe_ser_valido(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->create();

        $this->postJson("/api/partidas/{$partida->id}/movimientos", [])
            ->assertUnprocessable()->assertJsonValidationErrors('movimiento');

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'lagarto'])
            ->assertUnprocessable()->assertJsonValidationErrors('movimiento');
    }

    public function test_no_se_puede_jugar_ni_ver_la_partida_de_otro(): void
    {
        $this->jugadorIdentificado();
        $ajena = Partida::factory()->create();

        $this->postJson("/api/partidas/{$ajena->id}/movimientos", ['movimiento' => 'piedra'])->assertForbidden();
        $this->getJson("/api/partidas/{$ajena->id}")->assertForbidden();
        $this->getJson("/api/partidas/{$ajena->id}/ganador")->assertForbidden();
    }

    public function test_un_administrador_puede_consultar_cualquier_partida_pero_no_jugarla(): void
    {
        $ajena = Partida::factory()->create();
        Sanctum::actingAs(Jugador::factory()->admin()->create());

        $this->getJson("/api/partidas/{$ajena->id}")->assertOk();
        $this->postJson("/api/partidas/{$ajena->id}/movimientos", ['movimiento' => 'piedra'])->assertForbidden();
    }

    public function test_el_detalle_incluye_las_rondas_en_orden(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->create(['mejor_de' => 5]);
        $this->maquinaQueElige(Movimiento::Piedra, Movimiento::Papel);

        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'piedra']);
        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'tijera']);

        $this->getJson("/api/partidas/{$partida->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.rondas')
            ->assertJsonPath('data.rondas.0.resultado', 'empate')
            ->assertJsonPath('data.rondas.1.resultado', 'jugador');
    }

    public function test_el_listado_solo_incluye_mis_partidas(): void
    {
        $jugador = $this->jugadorIdentificado();
        Partida::factory()->count(2)->for($jugador)->create();
        Partida::factory()->create();

        $this->getJson('/api/partidas')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_el_ganador_se_consulta_antes_y_despues_de_terminar(): void
    {
        $jugador = $this->jugadorIdentificado();
        $enCurso = Partida::factory()->for($jugador)->create();
        $terminada = Partida::factory()->for($jugador)->ganadaPor('maquina')->create();

        $this->getJson("/api/partidas/{$enCurso->id}/ganador")
            ->assertOk()
            ->assertJsonPath('finalizada', false)
            ->assertJsonPath('ganador', null);

        $this->getJson("/api/partidas/{$terminada->id}/ganador")
            ->assertOk()
            ->assertJsonPath('finalizada', true)
            ->assertJsonPath('ganador', 'maquina');
    }

    public function test_el_perfil_muestra_las_estadisticas(): void
    {
        $jugador = $this->jugadorIdentificado();
        Partida::factory()->count(2)->for($jugador)->ganadaPor('jugador')->create();
        Partida::factory()->for($jugador)->ganadaPor('maquina')->create();
        Partida::factory()->for($jugador)->create();

        $this->getJson('/api/perfil')
            ->assertOk()
            ->assertJsonPath('data.partidas_jugadas', 3)
            ->assertJsonPath('data.partidas_ganadas', 2);
    }

    public function test_el_ranking_ordena_por_victorias_y_es_publico(): void
    {
        $lider = Jugador::factory()->create(['nombre' => 'lider']);
        $segundo = Jugador::factory()->create(['nombre' => 'segundo']);
        Jugador::factory()->create(['nombre' => 'sinpartidas']);
        Partida::factory()->count(3)->for($lider)->ganadaPor('jugador')->create();
        Partida::factory()->for($segundo)->ganadaPor('jugador')->create();
        Partida::factory()->for($segundo)->ganadaPor('maquina')->create();

        $this->getJson('/api/ranking')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.nombre', 'lider')
            ->assertJsonPath('0.posicion', 1)
            ->assertJsonPath('0.partidas_ganadas', 3)
            ->assertJsonPath('1.nombre', 'segundo')
            ->assertJsonPath('1.partidas_jugadas', 2);
    }

    public function test_la_lista_de_movimientos_indica_a_quien_vence_cada_uno(): void
    {
        $this->getJson('/api/movimientos')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonFragment(['nombre' => 'piedra', 'vence_a' => 'tijera'])
            ->assertJsonFragment(['nombre' => 'papel', 'vence_a' => 'piedra'])
            ->assertJsonFragment(['nombre' => 'tijera', 'vence_a' => 'papel']);
    }

    public function test_al_borrar_un_jugador_se_borran_sus_partidas_y_rondas(): void
    {
        $jugador = $this->jugadorIdentificado();
        $partida = Partida::factory()->for($jugador)->create();
        $this->maquinaQueElige(Movimiento::Piedra);
        $this->postJson("/api/partidas/{$partida->id}/movimientos", ['movimiento' => 'papel']);

        $this->deleteJson("/api/jugadores/{$jugador->id}")->assertOk();

        $this->assertDatabaseCount('partidas', 0);
        $this->assertDatabaseCount('rondas', 0);
    }
}
