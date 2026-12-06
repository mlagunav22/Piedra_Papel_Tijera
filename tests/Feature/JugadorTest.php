<?php

namespace Tests\Feature;

use App\Models\Jugador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JugadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_administrador_puede_listar_jugadores(): void
    {
        Jugador::factory()->count(2)->create();
        Sanctum::actingAs(Jugador::factory()->admin()->create());

        $this->getJson('/api/jugadores')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_un_jugador_normal_no_puede_listar_jugadores(): void
    {
        Sanctum::actingAs(Jugador::factory()->create());

        $this->getJson('/api/jugadores')->assertForbidden();
    }

    public function test_un_jugador_ve_su_ficha_pero_no_la_de_otro(): void
    {
        $yo = Jugador::factory()->create();
        $otro = Jugador::factory()->create();
        Sanctum::actingAs($yo);

        $this->getJson("/api/jugadores/{$yo->id}")->assertOk()->assertJsonPath('data.nombre', $yo->nombre);
        $this->getJson("/api/jugadores/{$otro->id}")->assertForbidden();
    }

    public function test_un_administrador_ve_la_ficha_de_cualquiera(): void
    {
        $otro = Jugador::factory()->create();
        Sanctum::actingAs(Jugador::factory()->admin()->create());

        $this->getJson("/api/jugadores/{$otro->id}")->assertOk();
    }

    public function test_un_jugador_puede_cambiar_su_nombre_y_su_contrasena(): void
    {
        $yo = Jugador::factory()->create();
        Sanctum::actingAs($yo);

        $this->putJson("/api/jugadores/{$yo->id}", ['nombre' => 'nuevo', 'password' => 'otraclave'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'nuevo');

        $this->assertTrue(password_verify('otraclave', $yo->fresh()->password));
    }

    public function test_un_jugador_no_puede_ascenderse_a_administrador(): void
    {
        $yo = Jugador::factory()->create();
        Sanctum::actingAs($yo);

        $this->putJson("/api/jugadores/{$yo->id}", ['rol' => 'admin'])->assertForbidden();

        $this->assertSame('jugador', $yo->fresh()->rol);
    }

    public function test_un_administrador_puede_cambiar_el_rol(): void
    {
        $otro = Jugador::factory()->create();
        Sanctum::actingAs(Jugador::factory()->admin()->create());

        $this->putJson("/api/jugadores/{$otro->id}", ['rol' => 'admin'])->assertOk();

        $this->assertSame('admin', $otro->fresh()->rol);
    }

    public function test_no_se_puede_usar_el_nombre_de_otro_jugador(): void
    {
        $yo = Jugador::factory()->create();
        $otro = Jugador::factory()->create();
        Sanctum::actingAs($yo);

        $this->putJson("/api/jugadores/{$yo->id}", ['nombre' => $otro->nombre])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nombre');
    }

    public function test_un_jugador_puede_borrar_su_cuenta_pero_no_la_de_otro(): void
    {
        $yo = Jugador::factory()->create();
        $otro = Jugador::factory()->create();
        Sanctum::actingAs($yo);

        $this->deleteJson("/api/jugadores/{$otro->id}")->assertForbidden();
        $this->deleteJson("/api/jugadores/{$yo->id}")->assertOk();

        $this->assertModelMissing($yo);
        $this->assertModelExists($otro);
    }

    public function test_un_jugador_inexistente_devuelve_404(): void
    {
        Sanctum::actingAs(Jugador::factory()->admin()->create());

        $this->getJson('/api/jugadores/999')->assertNotFound();
    }
}
