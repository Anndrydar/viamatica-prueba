<?php

namespace Database\Seeders;

use App\Models\Opcion;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Roles y opciones de menu. El frontend construye el menu con GET /api/menu.
 */
class RolOpcionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::updateOrCreate(
            ['nombre' => Role::ADMINISTRADOR],
            ['descripcion' => 'Gestiona usuarios comunes, desbloqueos y carga masiva']
        );

        $usuario = Role::updateOrCreate(
            ['nombre' => Role::USUARIO],
            ['descripcion' => 'Usuario comun']
        );

        // [nombre, url, icono, orden, roles]
        $opciones = [
            ['Bienvenida', '/bienvenida', 'home', 1, [$admin, $usuario]],
            ['Dashboard', '/dashboard', 'chart', 2, [$admin]],
            ['Usuarios', '/usuarios', 'users', 3, [$admin]],
            ['Carga masiva', '/usuarios/importar', 'upload', 4, [$admin]],
            ['Mi cuenta', '/mi-cuenta', 'user', 5, [$admin, $usuario]],
        ];

        foreach ($opciones as [$nombre, $url, $icono, $orden, $roles]) {
            $opcion = Opcion::updateOrCreate(
                ['url' => $url],
                ['nombre' => $nombre, 'icono' => $icono, 'orden' => $orden, 'estado' => true]
            );

            $opcion->roles()->syncWithoutDetaching(collect($roles)->pluck('id')->all());
        }
    }
}
