<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Persona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecuperacionPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuario(): User
    {
        $persona = Persona::create([
            'nombres' => 'Carlos Eduardo',
            'apellidos' => 'Mendoza Vera',
            'identificacion' => '0918273645',
        ]);

        return User::create([
            'persona_id' => $persona->id,
            'username' => 'Carlos2026X',
            'email' => 'cmendozav@mail.com',
            'password' => 'Carlos#2026',
            'estado' => true,
            'intentos_fallidos' => 0,
        ]);
    }




private function crearSesionActiva(User $usuario): string
{
    $token = $usuario->createToken('sesion-web')->plainTextToken;

    DB::table('sesiones')->insert([
        'usuario_id' => $usuario->id,
        'token_hash' => hash('sha256', $token),
        'ip' => '127.0.0.1',
        'user_agent' => 'Prueba automatizada',
        'iniciada_at' => now(),
        'ultima_actividad_at' => now(),
        'expira_at' => now()->addHours(8),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $token;
}


    public function test_solicitud_responde_correctamente_con_correo_no_registrado(): void
    {
        $response = $this->postJson('/api/recuperar-password', [
            'email' => 'desconocido@mail.com',
        ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Si el correo está registrado, recibirás instrucciones para recuperar tu contraseña.',
            ]);

        $this->assertDatabaseCount('recuperaciones_password', 0);
    }

    public function test_solicitud_crea_token_para_usuario_existente(): void
    {
        Mail::fake();

        $usuario = $this->crearUsuario();

        $response = $this->postJson('/api/recuperar-password', [
            'email' => $usuario->email,
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('recuperaciones_password', [
            'usuario_id' => $usuario->id,
        ]);

        $this->assertDatabaseMissing('recuperaciones_password', [
            'usuario_id' => $usuario->id,
            'token_hash' => 'token_en_texto_plano',
        ]);
    }

    public function test_token_valido_permite_restablecer_contrasena(): void
    {
        $usuario = $this->crearUsuario();

        $token = Str::random(64);

        DB::table('recuperaciones_password')->insert([
            'usuario_id' => $usuario->id,
            'token_hash' => hash('sha256', $token),
            'expira_at' => now()->addMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/restablecer-password', [
            'email' => $usuario->email,
            'token' => $token,
            'password' => 'NuevaClave#2026',
            'password_confirmation' => 'NuevaClave#2026',
        ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'La contraseña se ha restablecido correctamente.',
            ]);

        $usuario->refresh();

        $this->assertTrue(
            Hash::check('NuevaClave#2026', $usuario->password)
        );

        $this->assertDatabaseMissing('recuperaciones_password', [
            'usuario_id' => $usuario->id,
            'token_hash' => hash('sha256', $token),
            'usado_at' => null,
        ]);
    }

    public function test_token_incorrecto_no_permite_cambiar_contrasena(): void
    {
        $usuario = $this->crearUsuario();

        $response = $this->postJson('/api/restablecer-password', [
            'email' => $usuario->email,
            'token' => 'token_incorrecto',
            'password' => 'NuevaClave#2026',
            'password_confirmation' => 'NuevaClave#2026',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);

        $usuario->refresh();

        $this->assertTrue(
            Hash::check('Carlos#2026', $usuario->password)
        );
    }

    public function test_token_vencido_no_permite_cambiar_contrasena(): void
    {
        $usuario = $this->crearUsuario();

        $token = Str::random(64);

        DB::table('recuperaciones_password')->insert([
            'usuario_id' => $usuario->id,
            'token_hash' => hash('sha256', $token),
            'expira_at' => now()->subMinutes(1),
            'created_at' => now()->subMinutes(20),
            'updated_at' => now()->subMinutes(20),
        ]);

        $response = $this->postJson('/api/restablecer-password', [
            'email' => $usuario->email,
            'token' => $token,
            'password' => 'NuevaClave#2026',
            'password_confirmation' => 'NuevaClave#2026',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);

        $usuario->refresh();

        $this->assertTrue(
            Hash::check('Carlos#2026', $usuario->password)
        );
    }

    public function test_token_usado_no_puede_volver_a_utilizarse(): void
    {
        $usuario = $this->crearUsuario();

        $token = Str::random(64);

        DB::table('recuperaciones_password')->insert([
            'usuario_id' => $usuario->id,
            'token_hash' => hash('sha256', $token),
            'expira_at' => now()->addMinutes(15),
            'usado_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/restablecer-password', [
            'email' => $usuario->email,
            'token' => $token,
            'password' => 'NuevaClave#2026',
            'password_confirmation' => 'NuevaClave#2026',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);

        $usuario->refresh();

        $this->assertTrue(
            Hash::check('Carlos#2026', $usuario->password)
        );
    }





public function test_recuperar_contrasena_cierra_sesion_activa(): void
{
    $usuario = $this->crearUsuario();

    $this->crearSesionActiva($usuario);

    $this->postJson('/api/restablecer-password', [
        'email' => $usuario->email,
        'token' => $this->crearTokenRecuperacion($usuario),
        'password' => 'NuevaClave#2026',
        'password_confirmation' => 'NuevaClave#2026',
    ])->assertOk();

    $this->assertDatabaseHas('sesiones', [
        'usuario_id' => $usuario->id,
        'motivo_cierre' => 'RECUPERACION_PASSWORD',
    ]);
}

public function test_recuperar_contrasena_revoca_tokens_anteriores(): void
{
    $usuario = $this->crearUsuario();

    $tokenAnterior = $this->crearSesionActiva($usuario);

    $this->postJson('/api/restablecer-password', [
        'email' => $usuario->email,
        'token' => $this->crearTokenRecuperacion($usuario),
        'password' => 'NuevaClave#2026',
        'password_confirmation' => 'NuevaClave#2026',
    ])->assertOk();

    $this->withToken($tokenAnterior)
        ->getJson('/api/user')
        ->assertUnauthorized();
}

public function test_usuario_puede_iniciar_sesion_con_nueva_contrasena(): void
{
    $usuario = $this->crearUsuario();

    $this->postJson('/api/restablecer-password', [
        'email' => $usuario->email,
        'token' => $this->crearTokenRecuperacion($usuario),
        'password' => 'NuevaClave#2026',
        'password_confirmation' => 'NuevaClave#2026',
    ])->assertOk();

    $this->postJson('/api/login', [
        'login' => $usuario->username,
        'password' => 'NuevaClave#2026',
    ])->assertOk();
}

private function crearTokenRecuperacion(User $usuario): string
{
    $token = Str::random(64);

    DB::table('recuperaciones_password')->insert([
        'usuario_id' => $usuario->id,
        'token_hash' => hash('sha256', $token),
        'expira_at' => now()->addMinutes(15),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $token;
}
}
