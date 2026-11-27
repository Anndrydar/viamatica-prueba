<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Persona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use RefreshDatabase;

    private function datosRegistro(array $datos = []): array
    {
        return array_merge([
            'nombres' => 'Juan Alberto',
            'apellidos' => 'Piguave Loor',
            'identificacion' => '1203574901',
            'fecha_nacimiento' => '1998-05-15',
            'username' => 'Juan2026X',
            'password' => 'Prueba#2026',
        ], $datos);
    }

    public function test_usuario_puede_registrarse_correctamente(): void
    {
        $response = $this->postJson(
            '/api/registro',
            $this->datosRegistro()
        );

        $response->assertCreated();

        $this->assertDatabaseHas('personas', [
            'identificacion' => '1203574901',
        ]);

        $this->assertDatabaseHas('usuarios', [
            'username' => 'Juan2026X',
            'email' => 'jpiguavel@mail.com',
        ]);
    }

    public function test_no_permite_identificacion_duplicada(): void
    {
        $this->postJson('/api/registro', $this->datosRegistro());

        $response = $this->postJson(
            '/api/registro',
            $this->datosRegistro([
                'username' => 'Carlos2026X',
                'identificacion' => '1203574901',
            ])
        );

        $response->assertUnprocessable();
    }

    public function test_no_permite_username_duplicado(): void
    {
        $this->postJson('/api/registro', $this->datosRegistro());

        $response = $this->postJson(
            '/api/registro',
            $this->datosRegistro([
                'nombres' => 'Carlos Eduardo',
                'username' => 'Juan2026X',
                'identificacion' => '0918273645',
            ])
        );

        $response->assertUnprocessable();
    }

    public function test_rechaza_contrasena_que_no_cumple_requisitos(): void
    {
        $response = $this->postJson(
            '/api/registro',
            $this->datosRegistro([
                'password' => 'password123',
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_rechaza_identificacion_con_longitud_incorrecta(): void
    {
        $response = $this->postJson(
            '/api/registro',
            $this->datosRegistro([
                'identificacion' => '12345',
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['identificacion']);
    }

    public function test_correo_se_genera_correctamente(): void
    {
        $response = $this->postJson(
            '/api/registro',
            $this->datosRegistro()
        );

        $response->assertCreated()
            ->assertJsonPath('data.usuario.email', 'jpiguavel@mail.com');
    }
}
