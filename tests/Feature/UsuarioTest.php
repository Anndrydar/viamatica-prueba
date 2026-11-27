<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Persona;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuario(
        string $username = 'Comun2026X',
        string $identificacion = '0938475612'
    ): User {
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


    public function test_administrador_puede_listar_usuarios(): void
    {
        $administrador = $this->crearAdministrador();
        $this->crearUsuario();

        $response = $this->autenticar($administrador)
            ->getJson('/api/usuarios');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'current_page',
                'per_page',
                'total',
            ]);
    }

    public function test_usuario_comun_no_puede_listar_usuarios(): void
    {
        $usuario = $this->crearUsuario();

        $response = $this->autenticar($usuario)
            ->getJson('/api/usuarios');

        $response->assertForbidden();
    }

    public function test_usuario_no_autenticado_no_puede_listar_usuarios(): void
    {
        $this->getJson('/api/usuarios')
            ->assertUnauthorized();
    }

    public function test_administrador_puede_consultar_un_usuario(): void
    {
        $administrador = $this->crearAdministrador();

        $usuario = $this->crearUsuario();

        $response = $this->autenticar($administrador)
            ->getJson("/api/usuarios/{$usuario->id}");

        $response->assertOk()
            ->assertJsonPath('data.username', $usuario->username);
    }

    public function test_usuario_comun_no_puede_consultar_un_usuario(): void
    {
        $usuarioComun = $this->crearUsuario();

        $otroUsuario = $this->crearUsuario(
            'Otro2026X',
            '0948572613'
        );

        $response = $this->autenticar($usuarioComun)
            ->getJson("/api/usuarios/{$otroUsuario->id}");

        $response->assertForbidden();
    }

    public function test_administrador_puede_crear_usuario(): void
    {
        $administrador = $this->crearAdministrador();

        $response = $this->autenticar($administrador)
            ->postJson('/api/usuarios', [
                'nombres' => 'Ana Maria',
                'apellidos' => 'Perez Lopez',
                'identificacion' => '1203574901',
                'fecha_nacimiento' => '1998-05-15',
                'username' => 'Ana2026XX',
                'password' => 'Prueba#2026',
            ]);

        $response->assertCreated()
            ->assertJson([
                'message' => 'Usuario creado correctamente.',
            ]);

        $this->assertDatabaseHas('usuarios', [
            'username' => 'Ana2026XX',
            'email' => 'aperezl@mail.com',
        ]);

        $this->assertDatabaseHas('personas', [
            'identificacion' => '1203574901',
        ]);
    }

    public function test_usuario_comun_no_puede_crear_usuarios(): void
    {
        $usuario = $this->crearUsuario();

        $response = $this->autenticar($usuario)
            ->postJson('/api/usuarios', [
                'nombres' => 'Ana Maria',
                'apellidos' => 'Perez Lopez',
                'identificacion' => '1203574901',
                'username' => 'Ana2026XX',
                'password' => 'Prueba#2026',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('usuarios', [
            'username' => 'Ana2026XX',
        ]);
    }

    public function test_administrador_puede_actualizar_usuario(): void
    {
        $administrador = $this->crearAdministrador();

        $usuario = $this->crearUsuario(
            'Usuario2026X',
            '0928374651'
        );

        $response = $this->autenticar($administrador)
            ->putJson("/api/usuarios/{$usuario->id}", [
                'nombres' => 'Carlos Alberto',
                'username' => 'Carlos2026X',
            ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Usuario actualizado correctamente.',
            ]);

        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'username' => 'Carlos2026X',
        ]);

        $this->assertDatabaseHas('personas', [
            'id' => $usuario->persona_id,
            'nombres' => 'Carlos Alberto',
        ]);
    }

    public function test_usuario_comun_no_puede_actualizar_usuarios(): void
    {
        $usuarioComun = $this->crearUsuario();

        $otroUsuario = $this->crearUsuario(
            'Otro2026X',
            '0948572613'
        );

        $response = $this->autenticar($usuarioComun)
            ->putJson("/api/usuarios/{$otroUsuario->id}", [
                'username' => 'Cambio2026X',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('usuarios', [
            'id' => $otroUsuario->id,
            'username' => 'Otro2026X',
        ]);
    }

    public function test_administrador_puede_eliminar_usuario(): void
    {
        $administrador = $this->crearAdministrador();

        $usuario = $this->crearUsuario(
            'Eliminar2026X',
            '0958672413'
        );

        $personaId = $usuario->persona_id;

        $response = $this->autenticar($administrador)
            ->deleteJson("/api/usuarios/{$usuario->id}");

        $response->assertOk()
            ->assertJson([
                'message' => 'Usuario eliminado correctamente.',
            ]);

        $this->assertSoftDeleted('usuarios', [
            'id' => $usuario->id,
        ]);

        $this->assertSoftDeleted('personas', [
            'id' => $personaId,
        ]);
    }

    public function test_usuario_comun_no_puede_eliminar_usuarios(): void
    {
        $usuarioComun = $this->crearUsuario();

        $otroUsuario = $this->crearUsuario(
            'Eliminar2026X',
            '0958672413'
        );

        $response = $this->autenticar($usuarioComun)
            ->deleteJson("/api/usuarios/{$otroUsuario->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('usuarios', [
            'id' => $otroUsuario->id,
            'deleted_at' => null,
        ]);
    }



public function test_administrador_puede_ordenar_usuarios_por_username_ascendente(): void
{
    $administrador = $this->crearAdministrador();

    $this->crearUsuario('Zebra2026X', '0911111111');
    $this->crearUsuario('Alfa2026X', '0922222222');
    $this->crearUsuario('Beta2026X', '0933333333');

    $response = $this->autenticar($administrador)
        ->getJson('/api/usuarios?ordenar_por=username&direccion=asc');

    $response->assertOk();

    $usuarios = $response->json('data');

    $nombres = array_column($usuarios, 'username');

    $ordenados = $nombres;
    sort($ordenados, SORT_STRING);

    $this->assertSame($ordenados, $nombres);
}

public function test_administrador_puede_ordenar_usuarios_por_email_descendente(): void
{
    $administrador = $this->crearAdministrador();

    $this->crearUsuario('Alfa2026X', '0911111111');
    $this->crearUsuario('Beta2026X', '0922222222');
    $this->crearUsuario('Zebra2026X', '0933333333');

    $response = $this->autenticar($administrador)
        ->getJson('/api/usuarios?ordenar_por=email&direccion=desc');

    $response->assertOk();

    $usuarios = $response->json('data');

    $correos = array_column($usuarios, 'email');

    $ordenados = $correos;
    rsort($ordenados, SORT_STRING);

    $this->assertSame($ordenados, $correos);
}

public function test_no_permite_ordenar_por_columna_no_autorizada(): void
{
    $administrador = $this->crearAdministrador();

    $response = $this->autenticar($administrador)
        ->getJson('/api/usuarios?ordenar_por=password&direccion=asc');

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['ordenar_por']);
}

public function test_no_permite_direccion_de_ordenamiento_invalida(): void
{
    $administrador = $this->crearAdministrador();

    $response = $this->autenticar($administrador)
        ->getJson('/api/usuarios?ordenar_por=username&direccion=incorrecta');

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['direccion']);
}



}
