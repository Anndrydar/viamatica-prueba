<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * Spec 002: tipo de usuario visible para todas las cuentas.
 */
class TipoUsuarioTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    public function test_ca2_el_listado_incluye_el_tipo_de_todas_las_cuentas(): void
    {
        $admin = $this->nuevoAdmin();
        $this->nuevoUsuario('Comun2026X', '0938475612');

        $tipos = collect($this->comoUsuario($admin)->getJson('/api/usuarios')->assertOk()->json('data'))
            ->pluck('tipo_usuario', 'username');

        $this->assertSame('Administrador', $tipos['Admin2026X']);
        $this->assertSame('Usuario', $tipos['Comun2026X']);
    }

    public function test_ca2_el_detalle_incluye_el_tipo_de_usuario(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)
            ->getJson("/api/usuarios/{$usuario->id}")
            ->assertOk()
            ->assertJsonPath('data.tipo_usuario', 'Usuario');
    }

    public function test_ca4_la_bienvenida_muestra_el_tipo_de_usuario(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)
            ->getJson('/api/perfil')
            ->assertOk()
            ->assertJsonPath('data.usuario.tipo_usuario', 'Usuario');
    }

    public function test_si_tiene_varios_roles_se_muestra_administrador(): void
    {
        $usuario = $this->nuevoUsuario('Mixto2026X', '0938475612');
        $usuario->roles()->attach(Role::firstOrCreate(['nombre' => Role::ADMINISTRADOR])->id);

        $this->assertSame('Administrador', $usuario->fresh()->tipoUsuario());
    }

    public function test_ca3_la_migracion_asigna_tipo_a_las_cuentas_sin_rol_y_es_idempotente(): void
    {
        $sinTipo = $this->nuevoUsuario('SinTipo2026X', '0938475612', null);
        $this->assertNull($sinTipo->tipoUsuario());

        $migracion = require database_path('migrations/2026_12_02_100000_asignar_tipo_usuario_a_cuentas_sin_rol.php');
        $migracion->up();
        $migracion->up(); // segunda ejecucion: no debe duplicar

        $this->assertSame('Usuario', $sinTipo->fresh()->tipoUsuario());
        $this->assertSame(1, DB::table('usuario_rol')->where('usuario_id', $sinTipo->id)->count());
        $this->assertSame(0, DB::table('usuarios')
            ->whereNotExists(fn ($q) => $q->from('usuario_rol')->whereColumn('usuario_rol.usuario_id', 'usuarios.id'))
            ->count());
    }
}
