<?php

namespace Database\Seeders;

use App\Models\Persona;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos de prueba. Credenciales documentadas en el README.
 * Contraseña de todos: Prueba#2026
 */
class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::where('nombre', Role::ADMINISTRADOR)->firstOrFail();
        $comun = Role::where('nombre', Role::USUARIO)->firstOrFail();

        $usuarios = [
            ['Admin Sistema', 'Principal Viamatica', '0912345678', 'Admin2026', 'aprincipalv@mail.com', $admin],
            ['Juan Alberto', 'Piguave Loor', '1203574901', 'JuanP2026', 'jpiguavel@mail.com', $comun],
            ['Maria Fernanda', 'Lopez Torres', '0923456781', 'MariaL2026', 'mlopezt@mail.com', $comun],
            ['Carlos Andres', 'Vera Mendoza', '0934567812', 'CarlosV2026', 'cveram@mail.com', $comun],
            ['Ana Lucia', 'Zambrano Ruiz', '0945678123', 'AnaZ2026', 'azambranor@mail.com', $comun],
        ];

        foreach ($usuarios as [$nombres, $apellidos, $identificacion, $username, $email, $rol]) {
            $persona = Persona::updateOrCreate(
                ['identificacion' => $identificacion],
                ['nombres' => $nombres, 'apellidos' => $apellidos, 'fecha_nacimiento' => '1995-06-15']
            );

            $usuario = User::updateOrCreate(
                ['persona_id' => $persona->id],
                [
                    'username' => $username,
                    'email' => $email,
                    'password' => 'Prueba#2026',
                    'estado' => true,
                    'intentos_fallidos' => 0,
                    'bloqueado_at' => null,
                ]
            );

            $usuario->roles()->syncWithoutDetaching([$rol->id]);
        }

        // Usuario bloqueado para probar el desbloqueo.
        $persona = Persona::updateOrCreate(
            ['identificacion' => '0956781234'],
            ['nombres' => 'Pedro Jose', 'apellidos' => 'Cedeño Bravo', 'fecha_nacimiento' => '1990-01-20']
        );

        $bloqueado = User::updateOrCreate(
            ['persona_id' => $persona->id],
            [
                'username' => 'PedroC2026',
                'email' => 'pcedenob@mail.com',
                'password' => 'Prueba#2026',
                'estado' => true,
                'intentos_fallidos' => 3,
                'bloqueado_at' => now(),
            ]
        );

        $bloqueado->roles()->syncWithoutDetaching([$comun->id]);
    }
}
