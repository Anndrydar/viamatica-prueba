<?php

namespace Tests\Feature;

use Database\Seeders\RolOpcionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

class MenuDashboardTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolOpcionSeeder::class);
    }

    public function test_menu_de_administrador_incluye_opciones_administrativas(): void
    {
        $admin = $this->nuevoAdmin();

        $urls = collect($this->comoUsuario($admin)->getJson('/api/menu')->assertOk()->json('data'))
            ->pluck('url');

        $this->assertTrue($urls->contains('/dashboard'));
        $this->assertTrue($urls->contains('/usuarios'));
    }

    public function test_menu_de_usuario_comun_no_incluye_opciones_administrativas(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $urls = collect($this->comoUsuario($usuario)->getJson('/api/menu')->assertOk()->json('data'))
            ->pluck('url');

        $this->assertTrue($urls->contains('/bienvenida'));
        $this->assertFalse($urls->contains('/dashboard'));
        $this->assertFalse($urls->contains('/usuarios'));
    }

    public function test_bienvenida_devuelve_datos_e_intentos_fallidos(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        DB::table('auditorias')->insert([
            'usuario_afectado_id' => $usuario->id,
            'accion' => 'LOGIN_FALLIDO',
            'resultado' => 'ERROR',
            'created_at' => now(),
        ]);

        $this->comoUsuario($usuario)
            ->getJson('/api/perfil')
            ->assertOk()
            ->assertJsonPath('data.usuario.username', 'Comun2026X')
            ->assertJsonPath('data.intentos_fallidos.total', 1);
    }

    public function test_dashboard_calcula_indicadores_con_funcion_almacenada(): void
    {
        $admin = $this->nuevoAdmin();
        $bloqueado = $this->nuevoUsuario('Bloqueo2026X', '0948572613');
        $bloqueado->update(['bloqueado_at' => now()]);

        $this->comoUsuario($admin)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.cuentas.total', 2)
            ->assertJsonPath('data.cuentas.bloqueadas', 1)
            ->assertJsonPath('data.sesiones.activas', 1)
            ->assertJsonCount(7, 'data.actividad_7_dias');
    }

    public function test_usuario_comun_no_accede_al_dashboard(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)->getJson('/api/dashboard')->assertForbidden();
    }
}
