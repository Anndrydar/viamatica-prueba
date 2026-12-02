<?php

namespace Tests\Feature;

use App\Mail\ActivacionCuentaMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * Spec 007: carga masiva sin contraseñas, con activación por enlace.
 */
class ActivacionCuentaTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    private const NUEVA = 'MiClave#2026';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /** Cliente autenticado como admin, reutilizado (sesión única: spec 005). */
    private ?self $clienteAdmin = null;

    private function admin(): static
    {
        return $this->clienteAdmin ??= $this->comoUsuario($this->nuevoAdmin());
    }

    private function importarUno(): User
    {
        $this->admin()->postJson('/api/usuarios/importar', ['filas' => [[
            'fila' => 2,
            'nombres' => 'Camila Andrea',
            'apellidos' => 'Ramos Vera',
            'identificacion' => '0961122334',
            'username' => 'CamilaR2026',
        ]]])->assertOk()->assertJsonPath('data.filas.0.activacion_enviada', true);

        return User::where('username', 'CamilaR2026')->firstOrFail();
    }

    /** Token del último correo de activación enviado a la cuenta. */
    private function tokenEnviado(User $usuario): string
    {
        $url = Mail::sent(ActivacionCuentaMail::class, fn ($m) => $m->hasTo($usuario->email))->last()->url;
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        return $query['token'];
    }

    private function activar(User $usuario, string $token)
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/restablecer-password', [
            'email' => $usuario->email,
            'token' => $token,
            'password' => self::NUEVA,
            'password_confirmation' => self::NUEVA,
        ]);
    }

    public function test_ca3_la_cuenta_importada_queda_pendiente_con_enlace_y_correo(): void
    {
        $usuario = $this->importarUno();

        $this->assertTrue($usuario->activacion_pendiente);
        $this->assertDatabaseHas('recuperaciones_password', ['usuario_id' => $usuario->id, 'tipo' => 'ACTIVACION', 'usado_at' => null]);
        Mail::assertSent(ActivacionCuentaMail::class, fn ($m) => $m->hasTo($usuario->email)
            && str_contains($m->url, '/activar-cuenta?'));

        // Solo se guarda el hash del token, nunca el token.
        $this->assertDatabaseMissing('recuperaciones_password', ['token_hash' => $this->tokenEnviado($usuario)]);
    }

    public function test_ca4_el_titular_crea_su_contrasena_y_puede_ingresar(): void
    {
        $usuario = $this->importarUno();

        $this->activar($usuario, $this->tokenEnviado($usuario))->assertOk();

        $this->assertFalse($usuario->fresh()->activacion_pendiente);
        $this->assertDatabaseHas('auditorias', ['usuario_afectado_id' => $usuario->id, 'accion' => 'CUENTA_ACTIVADA']);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/login', ['login' => 'CamilaR2026', 'password' => self::NUEVA])->assertOk();
    }

    public function test_ca5_el_enlace_no_puede_usarse_dos_veces(): void
    {
        $usuario = $this->importarUno();
        $token = $this->tokenEnviado($usuario);

        $this->activar($usuario, $token)->assertOk();
        $this->activar($usuario, $token)->assertUnprocessable()->assertJsonValidationErrors(['token']);
    }

    public function test_ca5_el_enlace_vencido_no_sirve(): void
    {
        $usuario = $this->importarUno();
        $token = $this->tokenEnviado($usuario);

        $this->travel(73)->hours();

        $this->activar($usuario, $token)->assertUnprocessable();
        $this->assertTrue($usuario->fresh()->activacion_pendiente);
    }

    public function test_ca6_una_cuenta_pendiente_no_ingresa_ni_acumula_intentos(): void
    {
        $usuario = $this->importarUno();

        for ($i = 1; $i <= 4; $i++) {
            $this->app['auth']->forgetGuards();
            $this->postJson('/api/login', ['login' => 'CamilaR2026', 'password' => 'Cualquiera#1'])
                ->assertUnauthorized()
                ->assertJsonPath('message', 'Credenciales incorrectas.');
        }

        $usuario->refresh();
        $this->assertSame(0, $usuario->intentos_fallidos);
        $this->assertNull($usuario->bloqueado_at);
    }

    public function test_ca7_el_reenvio_invalida_el_enlace_anterior(): void
    {
        $usuario = $this->importarUno();
        $anterior = $this->tokenEnviado($usuario);

        $this->admin()
            ->postJson("/api/usuarios/{$usuario->id}/reenviar-activacion")
            ->assertOk();

        $nuevo = $this->tokenEnviado($usuario);
        $this->assertNotSame($anterior, $nuevo);
        $this->assertDatabaseHas('auditorias', ['usuario_afectado_id' => $usuario->id, 'accion' => 'REENVIO_ACTIVACION']);

        $this->activar($usuario, $anterior)->assertUnprocessable();
        $this->activar($usuario, $nuevo)->assertOk();
    }

    public function test_el_reenvio_de_una_cuenta_ya_activa_responde_422(): void
    {
        $activo = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->admin()
            ->postJson("/api/usuarios/{$activo->id}/reenviar-activacion")
            ->assertUnprocessable();
    }

    public function test_ca8_un_usuario_comun_no_puede_reenviar_activaciones(): void
    {
        $usuario = $this->importarUno();
        $comun = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($comun)
            ->postJson("/api/usuarios/{$usuario->id}/reenviar-activacion")
            ->assertForbidden();
    }

    public function test_olvide_mi_contrasena_tambien_activa_una_cuenta_pendiente(): void
    {
        $usuario = $this->importarUno();

        $this->postJson('/api/recuperar-password', ['email' => $usuario->email])->assertOk();
        $token = DB::table('recuperaciones_password')->where('usuario_id', $usuario->id)->where('tipo', 'RECUPERACION')->exists();
        $this->assertTrue($token);

        $url = Mail::sent(\App\Mail\RecuperacionPasswordMail::class)->last()->url;
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->activar($usuario, $query['token'])->assertOk();
        $this->assertFalse($usuario->fresh()->activacion_pendiente);
    }

    public function test_ca9_la_pagina_puede_verificar_el_enlace_antes_de_mostrar_el_formulario(): void
    {
        $usuario = $this->importarUno();
        $token = $this->tokenEnviado($usuario);
        $verificar = fn (string $t) => $this->postJson('/api/verificar-enlace', ['email' => $usuario->email, 'token' => $t]);

        $verificar($token)->assertOk()->assertExactJson(['valido' => true]);
        $verificar('token-inventado')->assertOk()->assertExactJson(['valido' => false]);

        // Verificar no consume el enlace: sigue sirviendo para activar.
        $this->activar($usuario, $token)->assertOk();

        // Ya usado: la página lo sabrá al abrirse.
        $verificar($token)->assertOk()->assertExactJson(['valido' => false]);
    }

    public function test_ca9_un_enlace_vencido_se_informa_como_no_valido(): void
    {
        $usuario = $this->importarUno();
        $token = $this->tokenEnviado($usuario);

        $this->travel(73)->hours();

        $this->postJson('/api/verificar-enlace', ['email' => $usuario->email, 'token' => $token])
            ->assertOk()
            ->assertExactJson(['valido' => false]);
    }

    public function test_el_listado_informa_y_filtra_las_cuentas_pendientes(): void
    {
        $this->importarUno();

        $this->admin()
            ->getJson('/api/usuarios?estado=pendiente')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.pendiente_activacion', true);
    }
}
