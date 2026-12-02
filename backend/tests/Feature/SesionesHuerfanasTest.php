<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * Spec 005: recuperar el acceso con una sesión abierta.
 * Cada prueba cita el criterio de aceptación que verifica.
 */
class SesionesHuerfanasTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    private const CLAVE = 'Prueba#2026';

    private function login(string $login, string $password = self::CLAVE, array $extra = [])
    {
        // Evita que el guard reutilice el usuario de una solicitud anterior.
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/login', ['login' => $login, 'password' => $password] + $extra);
    }

    private function perfil(string $token)
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('/api/perfil');
    }

    private function sesionesActivas(int $usuarioId): int
    {
        return DB::table('sesiones')->where('usuario_id', $usuarioId)->whereNull('cerrada_at')->count();
    }

    public function test_ca1_sesion_inactiva_se_cierra_por_inactividad(): void
    {
        $this->nuevoUsuario('Comun2026X', '0938475612');
        $token = $this->login('Comun2026X')->assertOk()->json('data.token');

        $this->travel(31)->minutes();

        $this->perfil($token)
            ->assertUnauthorized()
            ->assertJsonPath('motivo', 'INACTIVIDAD')
            ->assertJsonPath('message', 'Tu sesión se cerró por inactividad. Inicia sesión nuevamente.');

        $this->assertDatabaseHas('sesiones', ['motivo_cierre' => 'INACTIVIDAD']);
    }

    public function test_la_actividad_renueva_la_sesion(): void
    {
        $this->nuevoUsuario('Comun2026X', '0938475612');
        $token = $this->login('Comun2026X')->assertOk()->json('data.token');

        $this->travel(20)->minutes();
        $this->perfil($token)->assertOk();

        // 40 minutos desde el login, pero solo 20 desde la última actividad.
        $this->travel(20)->minutes();
        $this->perfil($token)->assertOk();
    }

    public function test_ca2_sesion_huerfana_inactiva_no_bloquea_un_nuevo_login(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');
        $this->login('Comun2026X')->assertOk();

        // La pestaña se cerró sin cerrar sesión: el token se perdió.
        $this->travel(31)->minutes();

        $this->login('Comun2026X')->assertOk();

        $this->assertSame(1, $this->sesionesActivas($usuario->id));
        $this->assertDatabaseHas('sesiones', ['usuario_id' => $usuario->id, 'motivo_cierre' => 'INACTIVIDAD']);
    }

    public function test_ca3_y_ca6_sesion_vigente_responde_409_con_opcion_de_reemplazo(): void
    {
        $this->nuevoUsuario('Comun2026X', '0938475612');
        $this->login('Comun2026X')->assertOk();

        $this->login('Comun2026X')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Ya existe una sesión activa para este usuario.')
            ->assertJsonPath('puede_reemplazar', true)
            ->assertJsonStructure(['sesion_activa' => ['iniciada_at']]);
    }

    public function test_ca4_el_titular_puede_cerrar_la_otra_sesion_e_ingresar(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');
        $tokenAnterior = $this->login('Comun2026X')->assertOk()->json('data.token');

        $tokenNuevo = $this->login('Comun2026X', self::CLAVE, ['cerrar_sesion_anterior' => true])
            ->assertOk()
            ->json('data.token');

        $this->assertSame(1, $this->sesionesActivas($usuario->id));
        $this->assertDatabaseHas('sesiones', ['usuario_id' => $usuario->id, 'motivo_cierre' => 'REEMPLAZADA']);
        $this->assertDatabaseHas('auditorias', ['usuario_afectado_id' => $usuario->id, 'accion' => 'SESION_REEMPLAZADA']);

        $this->perfil($tokenAnterior)->assertUnauthorized();
        $this->perfil($tokenNuevo)->assertOk();
    }

    public function test_ca5_reemplazo_con_clave_incorrecta_no_cierra_la_otra_sesion(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');
        $tokenAnterior = $this->login('Comun2026X')->assertOk()->json('data.token');

        $this->login('Comun2026X', 'Incorrecta#1', ['cerrar_sesion_anterior' => true])
            ->assertUnauthorized()
            ->assertJsonMissingPath('puede_reemplazar')
            ->assertJsonMissingPath('sesion_activa');

        $this->assertSame(1, $this->sesionesActivas($usuario->id));
        $this->assertSame(1, $usuario->fresh()->intentos_fallidos);
        $this->perfil($tokenAnterior)->assertOk();
    }

    public function test_el_perfil_informa_la_vigencia_de_la_sesion(): void
    {
        $this->nuevoUsuario('Comun2026X', '0938475612');
        $token = $this->login('Comun2026X')->assertOk()->json('data.token');

        $this->perfil($token)
            ->assertOk()
            ->assertJsonPath('data.sesion.inactividad_minutos', 30)
            ->assertJsonStructure(['data' => ['sesion' => ['expira_at', 'inactividad_minutos']]]);
    }
}
