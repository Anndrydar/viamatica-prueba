<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

class ImportacionTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    private function csv(): UploadedFile
    {
        $contenido = implode("\n", [
            'nombres,apellidos,identificacion,fecha_nacimiento,username,password',
            'Juan Alberto,Piguave Loor,1203574901,1998-05-15,JuanP2026,Prueba#2026',
            'Juana Maria,Piguave Lopez,0923456781,1999-01-10,JuanaP2026,Prueba#2026',
            'Error Fila,Prueba Mal,1111222233,,malusuario,123',
            'Repetido Archivo,Piguave Loor,1203574901,,Otro2026X,Prueba#2026',
        ]);

        return UploadedFile::fake()->createWithContent('usuarios.csv', $contenido);
    }

    public function test_administrador_importa_csv_con_errores_por_fila(): void
    {
        $admin = $this->nuevoAdmin();

        $respuesta = $this->comoUsuario($admin)
            ->post('/api/usuarios/importar', ['archivo' => $this->csv()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.resumen.creados', 2)
            ->assertJsonPath('data.resumen.errores', 1)
            ->assertJsonPath('data.resumen.duplicados', 1);

        // Correo con sufijo numerico para el segundo "jpiguavel".
        $this->assertDatabaseHas('usuarios', ['username' => 'JuanP2026', 'email' => 'jpiguavel@mail.com']);
        $this->assertDatabaseHas('usuarios', ['username' => 'JuanaP2026', 'email' => 'jpiguavel1@mail.com']);

        $error = collect($respuesta->json('data.filas'))->firstWhere('estado', 'ERROR');
        $this->assertSame(4, $error['fila']);
        $this->assertNotEmpty($error['mensajes']);
    }

    public function test_reprocesar_el_mismo_archivo_no_duplica(): void
    {
        $admin = $this->nuevoAdmin();
        $cliente = $this->comoUsuario($admin);

        $cliente->post('/api/usuarios/importar', ['archivo' => $this->csv()], ['Accept' => 'application/json'])->assertOk();

        $cliente->post('/api/usuarios/importar', ['archivo' => $this->csv()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.resumen.creados', 0)
            ->assertJsonPath('data.resumen.duplicados', 3);

        $this->assertDatabaseCount('usuarios', 3);
    }

    public function test_usuario_comun_no_puede_importar(): void
    {
        $usuario = $this->nuevoUsuario('Comun2026X', '0938475612');

        $this->comoUsuario($usuario)
            ->post('/api/usuarios/importar', ['archivo' => $this->csv()], ['Accept' => 'application/json'])
            ->assertForbidden();
    }
}
