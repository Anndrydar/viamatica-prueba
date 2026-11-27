<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Persona;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class AdminUnlockTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuario(string $username, string $identificacion): User
    {
        $persona = Persona::create([
            'nombres' => 'Usuario Prueba',
            'apellidos' => 'Mendoza Vera',
            'identificacion' => $identificacion,
        ]);

        return User::create([
            'persona_id' => $persona->id,
            'username' => $username,
            'email' => strtolower($username) . '@mail.com',
            'password' => 'Prueba#2026',
            'estado' => true,
            'intentos_fallidos' => 0,
        ]);
    }

    private function crearAdministrador(): User
    {
        $administrador = $this->crearUsuario(
            'Admin2026X',
            '0918273645'
        );

        $rol = Role::create([
            'nombre' => 'Administrador',
            'descripcion' => 'Acceso administrativo',
        ]);

        $administrador->roles()->attach($rol->id);

        return $administrador;
    }

    public function test_administrador_puede_desbloquear_usuario(): void
    {
        $administrador = $this->crearAdministrador();

        $usuario = $this->crearUsuario(
            'Usuario2026X',
            '0928374651'
        );

        $usuario->update([
            'intentos_fallidos' => 3,
            'bloqueado_at' => now(),
        ]);

        $token = $administrador->createToken('test-admin')->plainTextToken;

        $response = $this->autenticar($administrador)->postJson(
            "/api/usuarios/{$usuario->id}/desbloquear"
        );

        $response->assertOk()
            ->assertJson([
                'message' => 'Cuenta desbloqueada correctamente.',
            ]);

        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'intentos_fallidos' => 0,
            'bloqueado_at' => null,
        ]);
    }

    public function test_usuario_comun_no_puede_desbloquear_cuentas(): void
    {
        $usuarioComun = $this->crearUsuario(
            'Comun2026X',
            '0938475612'
        );

        $usuarioBloqueado = $this->crearUsuario(
            'Bloqueado26X',
            '0948572613'
        );

        $usuarioBloqueado->update([
            'intentos_fallidos' => 3,
            'bloqueado_at' => now(),
        ]);

        $token = $usuarioComun->createToken('test-comun')->plainTextToken;

        $response = $this->autenticar($usuarioComun)->postJson(
            "/api/usuarios/{$usuarioBloqueado->id}/desbloquear"
        );

        $response->assertForbidden();
    }

    public function test_desbloquear_usuario_inexistente_devuelve_404(): void
    {
        $administrador = $this->crearAdministrador();

        $token = $administrador->createToken('test-admin')->plainTextToken;

        $response = $this->autenticar($administrador)->postJson(
            '/api/usuarios/999999/desbloquear'
        );

        $response->assertNotFound();
    }


private function autenticar(User $usuario): static
{
    $token = $usuario->createToken('test-token');
    $tokenHash = $token->accessToken->token;

    DB::table('sesiones')->insert([
        'usuario_id' => $usuario->id,
        'token_hash' => $tokenHash,
        'ip' => '127.0.0.1',
        'user_agent' => 'PHPUnit',
        'iniciada_at' => now(),
        'ultima_actividad_at' => now(),
        'expira_at' => now()->addHours(8),
        'cerrada_at' => null,
        'motivo_cierre' => null,
    ]);

    return $this->withToken($token->plainTextToken);
}



}
