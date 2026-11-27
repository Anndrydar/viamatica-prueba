<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Persona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuario(array $datos = []): User
    {
        $persona = Persona::create([
            'nombres' => 'Carlos Eduardo',
            'apellidos' => 'Mendoza Vera',
            'identificacion' => '0918273645',
        ]);

        return User::create(array_merge([
            'persona_id' => $persona->id,
            'username' => 'Carlos2026X',
            'email' => 'cmendozav@mail.com',
            'password' => 'Carlos#2026',
            'estado' => true,
            'intentos_fallidos' => 0,
        ], $datos));
    }

    public function test_usuario_puede_iniciar_sesion_con_credenciales_correctas(): void
{
    $usuario = $this->crearUsuario();

    $response = $this->postJson('/api/login', [
        'login' => $usuario->username,
        'password' => 'Carlos#2026',
    ]);

    $response->assertOk()
        ->assertJsonPath('status', 200)
        ->assertJsonPath('message', 'Inicio de sesión correcto.')
        ->assertJsonStructure([
            'data' => [
                'usuario' => [
                    'id',
                    'username',
                    'email',
                ],
                'token',
                'token_type',
                'expires_at',
            ],
        ]);
}


    public function test_login_rechaza_contrasena_incorrecta(): void
    {
        $this->crearUsuario();

        $response = $this->postJson('/api/login', [
            'login' => 'Carlos2026X',
            'password' => 'Incorrecta#2026',
        ]);

        $response->assertUnauthorized();
    }

    public function test_usuario_se_bloquea_al_tercer_intento_fallido(): void
    {
        $usuario = $this->crearUsuario();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/login', [
                'login' => $usuario->username,
                'password' => 'Incorrecta#2026',
            ]);
        }

        $usuario->refresh();

        $this->assertNotNull($usuario->bloqueado_at);
        $this->assertEquals(3, $usuario->intentos_fallidos);
    }
}
