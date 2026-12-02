<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SesionActivaTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuario(): User
    {
        $persona = Persona::create([
            'nombres' => 'Carlos Alberto',
            'apellidos' => 'Mendoza Vera',
            'identificacion' => '0938475612',
        ]);

        return User::create([
            'persona_id' => $persona->id,
            'username' => 'Carlos2026X',
            'email' => 'cmendozav@mail.com',
            'password' => 'Prueba#2026',
            'estado' => true,
            'intentos_fallidos' => 0,
        ]);
    }

    private function crearSesion(User $usuario, $expiracion): string
    {
        $token = $usuario->createToken('test-sesion');

        DB::table('sesiones')->insert([
            'usuario_id' => $usuario->id,
            'token_hash' => $token->accessToken->token,
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'iniciada_at' => now(),
            'ultima_actividad_at' => now(),
            'expira_at' => $expiracion,
            'cerrada_at' => null,
            'motivo_cierre' => null,
        ]);

        return $token->plainTextToken;
    }

    public function test_usuario_puede_acceder_con_sesion_vigente(): void
    {
        $usuario = $this->crearUsuario();

        $token = $this->crearSesion(
            $usuario,
            now()->addHours(8)
        );

        $response = $this->withToken($token)->getJson('/api/user');

        $response->assertOk();
    }

    public function test_sesion_vencida_es_rechazada_y_cerrada(): void
    {
        $usuario = $this->crearUsuario();

        $token = $this->crearSesion(
            $usuario,
            now()->subMinute()
        );

        $response = $this->withToken($token)->getJson('/api/user');

        $response->assertUnauthorized();

        $this->assertDatabaseHas('sesiones', [
            'usuario_id' => $usuario->id,
            'cerrada_at' => DB::table('sesiones')
                ->where('usuario_id', $usuario->id)
                ->value('cerrada_at'),
            'motivo_cierre' => 'EXPIRADA',
        ]);
    }
}
