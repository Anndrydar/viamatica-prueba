<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    public function test_usuario_comun_puede_ver_su_propia_cuenta(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)
            ->getJson("/api/usuarios/{$usuario->id}")
            ->assertOk()
            ->assertJsonPath('data.username', 'Comun2026X')
            ->assertJsonMissingPath('data.password');
    }

    public function test_usuario_comun_puede_editar_sus_datos_permitidos(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)
            ->putJson("/api/usuarios/{$usuario->id}", ['nombres' => 'Nuevo Nombre'])
            ->assertOk();

        $this->assertDatabaseHas('personas', ['id' => $usuario->persona_id, 'nombres' => 'Nuevo Nombre']);
    }

    public function test_usuario_comun_no_puede_cambiar_su_estado_ni_identificacion(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)
            ->putJson("/api/usuarios/{$usuario->id}", [
                'estado' => false,
                'identificacion' => '0912345670',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estado', 'identificacion']);

        $this->assertDatabaseHas('usuarios', ['id' => $usuario->id, 'estado' => true]);
    }

    public function test_administrador_no_puede_modificar_a_otro_administrador(): void
    {
        $admin = $this->nuevoAdmin();
        $otroAdmin = $this->nuevoAdmin('Admin2027X', '0928374651');

        $cliente = $this->comoUsuario($admin);

        $cliente->putJson("/api/usuarios/{$otroAdmin->id}", ['nombres' => 'Cambio'])
            ->assertForbidden();

        $cliente->deleteJson("/api/usuarios/{$otroAdmin->id}")
            ->assertForbidden();
    }

    public function test_administrador_no_puede_eliminarse_a_si_mismo(): void
    {
        $admin = $this->nuevoAdmin();

        $this->comoUsuario($admin)
            ->deleteJson("/api/usuarios/{$admin->id}")
            ->assertForbidden();
    }

    public function test_desactivar_cuenta_revoca_sus_sesiones_y_se_audita(): void
    {
        $admin = $this->nuevoAdmin();
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');
        $usuario->createToken('sesion');

        $this->comoUsuario($admin)
            ->putJson("/api/usuarios/{$usuario->id}", ['estado' => false])
            ->assertOk();

        $this->assertSame(0, $usuario->tokens()->count());
        $this->assertDatabaseHas('auditorias', [
            'accion' => 'CUENTA_DESACTIVADA',
            'actor_usuario_id' => $admin->id,
            'usuario_afectado_id' => $usuario->id,
        ]);
    }

    public function test_auditoria_no_guarda_la_contrasena(): void
    {
        $admin = $this->nuevoAdmin();
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($admin)
            ->putJson("/api/usuarios/{$usuario->id}", ['password' => 'Secreta#2027'])
            ->assertOk();

        $this->assertDatabaseMissing('auditorias', ['descripcion' => 'Secreta#2027']);
        $this->assertDatabaseHas('auditorias', [
            'accion' => 'USUARIO_ACTUALIZADO',
            'descripcion' => 'Campos modificados: password(***)',
        ]);
    }

    public function test_administrador_no_puede_desbloquear_a_otro_administrador(): void
    {
        $admin = $this->nuevoAdmin();
        $otroAdmin = $this->nuevoAdmin('Admin2027X', '0928374651');
        $otroAdmin->update(['bloqueado_at' => now(), 'intentos_fallidos' => 3]);

        $this->comoUsuario($admin)
            ->postJson("/api/usuarios/{$otroAdmin->id}/desbloquear")
            ->assertForbidden();
    }

    public function test_filtro_por_estado_bloqueado(): void
    {
        $admin = $this->nuevoAdmin();
        $this->nuevoUsuario('Activo2026X', '0938475612');
        $bloqueado = $this->nuevoUsuario('Bloqueo2026X', '0948572613');
        $bloqueado->update(['bloqueado_at' => now()]);

        $this->comoUsuario($admin)
            ->getJson('/api/usuarios?estado=bloqueado')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.username', 'Bloqueo2026X');
    }
}
