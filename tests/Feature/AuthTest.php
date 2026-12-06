<?php

namespace Tests\Feature;

use App\Models\Jugador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_jugador_puede_registrarse_y_recibe_un_token(): void
    {
        $respuesta = $this->postJson('/api/registro', ['nombre' => 'lucia', 'password' => 'clave123']);

        $respuesta->assertCreated()
            ->assertJsonPath('jugador.nombre', 'lucia')
            ->assertJsonPath('jugador.rol', 'jugador')
            ->assertJsonStructure(['token']);
    }

    public function test_la_contrasena_se_guarda_cifrada(): void
    {
        $this->postJson('/api/registro', ['nombre' => 'lucia', 'password' => 'clave123']);

        $guardada = Jugador::where('nombre', 'lucia')->value('password');

        $this->assertNotSame('clave123', $guardada);
        $this->assertTrue(Hash::check('clave123', $guardada));
    }

    public function test_no_se_puede_elegir_el_rol_al_registrarse(): void
    {
        $this->postJson('/api/registro', ['nombre' => 'lucia', 'password' => 'clave123', 'rol' => 'admin'])
            ->assertCreated()
            ->assertJsonPath('jugador.rol', 'jugador');
    }

    public function test_no_se_permite_repetir_nombre_ni_contrasenas_cortas(): void
    {
        Jugador::factory()->create(['nombre' => 'lucia']);

        $this->postJson('/api/registro', ['nombre' => 'lucia', 'password' => 'clave123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nombre');

        $this->postJson('/api/registro', ['nombre' => 'otra', 'password' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_login_correcto_devuelve_token(): void
    {
        Jugador::factory()->create(['nombre' => 'lucia', 'password' => 'clave123']);

        $this->postJson('/api/login', ['nombre' => 'lucia', 'password' => 'clave123'])
            ->assertOk()
            ->assertJsonStructure(['jugador' => ['id', 'nombre', 'rol'], 'token']);
    }

    public function test_login_con_datos_incorrectos_devuelve_401(): void
    {
        Jugador::factory()->create(['nombre' => 'lucia', 'password' => 'clave123']);

        $this->postJson('/api/login', ['nombre' => 'lucia', 'password' => 'mala'])->assertUnauthorized();
        $this->postJson('/api/login', ['nombre' => 'nadie', 'password' => 'clave123'])->assertUnauthorized();
    }

    public function test_el_perfil_exige_estar_identificado(): void
    {
        $this->getJson('/api/perfil')->assertUnauthorized();
    }

    public function test_el_perfil_devuelve_al_jugador_del_token(): void
    {
        $registro = $this->postJson('/api/registro', ['nombre' => 'lucia', 'password' => 'clave123']);

        $this->withToken($registro->json('token'))
            ->getJson('/api/perfil')
            ->assertOk()
            ->assertJsonPath('data.nombre', 'lucia');
    }

    public function test_tras_cerrar_sesion_el_token_deja_de_funcionar(): void
    {
        $token = $this->postJson('/api/registro', ['nombre' => 'lucia', 'password' => 'clave123'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_los_errores_se_devuelven_en_json_aunque_no_se_pida(): void
    {
        $this->post('/api/registro', [])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'password']);
    }
}
