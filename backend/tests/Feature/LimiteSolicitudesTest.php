<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * Spec 004: limite de solicitudes. Cada prueba cita el criterio que verifica.
 */
class LimiteSolicitudesTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    private function intentarLogin(string $login, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/login', ['login' => $login, 'password' => 'Incorrecta#1']);
    }

    public function test_ca1_el_sexto_intento_de_login_de_una_cuenta_recibe_429(): void
    {
        // Sin usuario real: el limite no depende de que la cuenta exista.
        for ($i = 1; $i <= 5; $i++) {
            $this->intentarLogin('nadie@mail.com')->assertUnauthorized();
        }

        $this->intentarLogin('nadie@mail.com')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonStructure(['message', 'retry_after'])
            ->assertJson(fn ($json) => $json->where('retry_after', fn ($s) => $s > 0)->etc());
    }

    public function test_ca2_el_limite_de_una_cuenta_no_bloquea_a_otra_cuenta_de_otra_ip(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->intentarLogin('atacada@mail.com', '10.0.0.1');
        }
        $this->intentarLogin('atacada@mail.com', '10.0.0.1')->assertStatus(429);

        $this->intentarLogin('otra@mail.com', '10.0.0.2')->assertUnauthorized();
    }

    public function test_el_limite_por_ip_frena_el_barrido_de_muchas_cuentas(): void
    {
        // 20 intentos por minuto desde una IP, aunque cada uno sea a otra cuenta.
        for ($i = 1; $i <= 20; $i++) {
            $this->intentarLogin("cuenta{$i}@mail.com", '10.0.0.9')->assertUnauthorized();
        }

        $this->intentarLogin('cuenta21@mail.com', '10.0.0.9')->assertStatus(429);
    }

    public function test_ca3_la_cuarta_recuperacion_del_mismo_correo_recibe_429(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/recuperar-password', ['email' => 'alguien@mail.com'])->assertOk();
        }

        $this->postJson('/api/recuperar-password', ['email' => 'alguien@mail.com'])
            ->assertStatus(429)
            ->assertJsonStructure(['message', 'retry_after']);
    }

    public function test_ca4_superar_un_limite_queda_registrado_en_el_log_sin_datos_sensibles(): void
    {
        Log::spy();

        for ($i = 1; $i <= 6; $i++) {
            $this->intentarLogin('victima@mail.com');
        }

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($mensaje, $contexto) => $mensaje === 'Limite de solicitudes superado'
                && $contexto['limitador'] === 'login'
                && !str_contains(json_encode($contexto), 'victima@mail.com'))
            ->once();
    }

    public function test_el_limite_general_del_api_aplica_a_usuarios_autenticados(): void
    {
        config(['seguridad.limites.api_usuario.intentos' => 3]);
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');
        $cliente = $this->comoUsuario($usuario);

        for ($i = 1; $i <= 3; $i++) {
            $cliente->getJson('/api/perfil')->assertOk();
        }

        $cliente->getJson('/api/perfil')->assertStatus(429);
    }
}
