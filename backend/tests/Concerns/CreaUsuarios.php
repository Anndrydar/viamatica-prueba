<?php

namespace Tests\Concerns;

use App\Models\Persona;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait CreaUsuarios
{
    protected function nuevoUsuario(string $username, string $identificacion, ?string $rol = Role::USUARIO): User
    {
        $persona = Persona::create([
            'nombres' => 'Usuario Prueba',
            'apellidos' => 'Mendoza Vera',
            'identificacion' => $identificacion,
        ]);

        $usuario = User::create([
            'persona_id' => $persona->id,
            'username' => $username,
            'email' => strtolower($username) . '@mail.com',
            'password' => 'Prueba#2026',
            'estado' => true,
        ]);

        if ($rol) {
            $usuario->roles()->attach(Role::firstOrCreate(['nombre' => $rol])->id);
        }

        return $usuario;
    }

    protected function nuevoAdmin(string $username = 'Admin2026X', string $identificacion = '0918273645'): User
    {
        return $this->nuevoUsuario($username, $identificacion, Role::ADMINISTRADOR);
    }

    protected function comoUsuario(User $usuario): static
    {
        // En pruebas, el guard recuerda al usuario de la solicitud anterior:
        // al cambiar de identidad hay que olvidarlo.
        $this->app['auth']->forgetGuards();

        $token = $usuario->createToken('test-token');

        DB::table('sesiones')->insert([
            'usuario_id' => $usuario->id,
            'token_hash' => $token->accessToken->token,
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'iniciada_at' => now(),
            'ultima_actividad_at' => now(),
            'expira_at' => now()->addHours(8),
        ]);

        return $this->withToken($token->plainTextToken);
    }
}
