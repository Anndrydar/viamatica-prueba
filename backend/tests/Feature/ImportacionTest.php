<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * Spec 003: carga masiva procesada en el navegador.
 * El servidor recibe filas JSON (nunca un archivo) y las vuelve a validar.
 */
class ImportacionTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Mail::fake(); // la importación envía correos de activación (spec 007)
    }

    private function fila(int $numero, array $datos = []): array
    {
        return array_merge([
            'fila' => $numero,
            'nombres' => 'Juan Alberto',
            'apellidos' => 'Piguave Loor',
            'identificacion' => '1203574901',
            'fecha_nacimiento' => '1998-05-15',
            'username' => 'JuanP2026',
        ], $datos);
    }

    private function lote(): array
    {
        return [
            $this->fila(2),
            $this->fila(3, ['nombres' => 'Juana Maria', 'apellidos' => 'Piguave Lopez', 'identificacion' => '0923456781', 'username' => 'JuanaP2026']),
            // Valida para el navegador pero no para el servidor (CA-5): identificacion con 4 digitos iguales.
            $this->fila(4, ['identificacion' => '1111222233', 'username' => 'Error2026X']),
            $this->fila(5, ['nombres' => 'Repetido', 'username' => 'Otro2026X']), // identificacion repetida en el lote
        ];
    }

    public function test_ca3_procesa_filas_json_con_resultado_por_fila(): void
    {
        $admin = $this->nuevoAdmin();

        $respuesta = $this->comoUsuario($admin)
            ->postJson('/api/usuarios/importar', ['filas' => $this->lote()])
            ->assertOk()
            ->assertJsonPath('data.resumen.creados', 2)
            ->assertJsonPath('data.resumen.errores', 1)
            ->assertJsonPath('data.resumen.duplicados', 1);

        // Correo con sufijo numerico para el segundo "jpiguavel".
        $this->assertDatabaseHas('usuarios', ['username' => 'JuanP2026', 'email' => 'jpiguavel@mail.com']);
        $this->assertDatabaseHas('usuarios', ['username' => 'JuanaP2026', 'email' => 'jpiguavel1@mail.com']);

        // Las cuentas importadas siempre son de tipo Usuario (spec 002).
        $this->assertSame('Usuario', \App\Models\User::where('username', 'JuanaP2026')->first()->tipoUsuario());

        $filas = collect($respuesta->json('data.filas'))->keyBy('fila');
        $this->assertSame('CREADO', $filas[2]['estado']);
        $this->assertSame('DUPLICADO', $filas[5]['estado']);
    }

    public function test_ca5_el_servidor_vuelve_a_validar_cada_fila(): void
    {
        $admin = $this->nuevoAdmin();

        $fila = collect($this->comoUsuario($admin)
            ->postJson('/api/usuarios/importar', ['filas' => $this->lote()])
            ->json('data.filas'))->firstWhere('fila', 4);

        $this->assertSame('ERROR', $fila['estado']);
        $this->assertStringContainsString('cuatro dígitos iguales', implode(' ', $fila['mensajes']));
    }

    public function test_ca4_reprocesar_las_mismas_filas_no_duplica(): void
    {
        $admin = $this->nuevoAdmin();
        $cliente = $this->comoUsuario($admin);

        $cliente->postJson('/api/usuarios/importar', ['filas' => $this->lote()])->assertOk();

        $cliente->postJson('/api/usuarios/importar', ['filas' => $this->lote()])
            ->assertOk()
            ->assertJsonPath('data.resumen.creados', 0)
            ->assertJsonPath('data.resumen.duplicados', 3);

        $this->assertDatabaseCount('usuarios', 3); // admin + 2 importados
    }

    public function test_ca6_un_usuario_comun_no_puede_importar(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)
            ->postJson('/api/usuarios/importar', ['filas' => $this->lote()])
            ->assertForbidden();

        $this->assertDatabaseMissing('usuarios', ['username' => 'JuanP2026']);
    }

    public function test_ca7_un_lote_de_mas_de_200_filas_se_rechaza(): void
    {
        $admin = $this->nuevoAdmin();
        $filas = array_map(fn ($i) => $this->fila($i + 2, ['username' => "Lote{$i}User1"]), range(1, 201));

        $this->comoUsuario($admin)
            ->postJson('/api/usuarios/importar', ['filas' => $filas])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['filas']);
    }

    public function test_el_servidor_no_acepta_archivos(): void
    {
        $admin = $this->nuevoAdmin();
        $archivo = \Illuminate\Http\UploadedFile::fake()->createWithContent('usuarios.csv', "nombres,apellidos\nJuan,Perez");

        $this->comoUsuario($admin)
            ->post('/api/usuarios/importar', ['archivo' => $archivo], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['filas']);
    }

    public function test_una_carrera_con_otra_carga_se_reporta_como_duplicado_y_no_como_error(): void
    {
        $admin = $this->nuevoAdmin();

        // Simula que otra importación simultánea insertó el registro justo
        // después de la verificación previa: el índice único lo rechaza.
        $this->mock(\App\Services\UsuarioService::class)
            ->shouldReceive('crear')
            ->andThrow(new \Illuminate\Database\UniqueConstraintViolationException(
                'pgsql', 'insert into usuarios ...', [], new \Exception('duplicate key')
            ));

        $fila = $this->comoUsuario($admin)
            ->postJson('/api/usuarios/importar', ['filas' => [$this->fila(2)]])
            ->assertOk()
            ->assertJsonPath('data.resumen.duplicados', 1)
            ->assertJsonPath('data.resumen.errores', 0)
            ->json('data.filas.0');

        $this->assertSame('DUPLICADO', $fila['estado']);
        $this->assertStringContainsString('carga simultánea', $fila['mensajes'][0]);
    }

    public function test_spec007_ca2_un_lote_con_contrasenas_se_rechaza(): void
    {
        $admin = $this->nuevoAdmin();

        $this->comoUsuario($admin)
            ->postJson('/api/usuarios/importar', ['filas' => [$this->fila(2, ['password' => 'Prueba#2026'])]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['filas.0.password']);

        $this->assertDatabaseMissing('usuarios', ['username' => 'JuanP2026']);
    }

    public function test_un_lote_vacio_se_rechaza(): void
    {
        $admin = $this->nuevoAdmin();

        $this->comoUsuario($admin)
            ->postJson('/api/usuarios/importar', ['filas' => []])
            ->assertUnprocessable();
    }
}
