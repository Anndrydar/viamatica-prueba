<?php

namespace App\Policies;

use App\Models\User;

/**
 * Autorizacion por rol y por propietario del recurso.
 *
 * - El administrador gestiona usuarios comunes.
 * - Un administrador no puede modificar ni eliminar a otro administrador.
 * - El usuario comun solo puede ver y editar su propia cuenta
 *   (los campos permitidos se limitan en UpdateUsuarioRequest).
 */
class UsuarioPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->esAdministrador();
    }

    public function view(User $actor, User $usuario): bool
    {
        return $actor->is($usuario) || $actor->esAdministrador();
    }

    public function create(User $actor): bool
    {
        return $actor->esAdministrador();
    }

    public function update(User $actor, User $usuario): bool
    {
        if ($actor->is($usuario)) {
            return true;
        }

        return $actor->esAdministrador() && !$usuario->esAdministrador();
    }

    public function delete(User $actor, User $usuario): bool
    {
        return $actor->esAdministrador()
            && !$actor->is($usuario)
            && !$usuario->esAdministrador();
    }

    /**
     * Spec 007: reenviar el enlace de activacion. Misma regla que desbloquear:
     * un administrador gestiona cuentas comunes, no las de otros administradores.
     */
    public function reenviarActivacion(User $actor, User $usuario): bool
    {
        return $actor->esAdministrador() && !$usuario->esAdministrador();
    }

    public function desbloquear(User $actor, User $usuario): bool
    {
        return $actor->esAdministrador() && !$usuario->esAdministrador();
    }

    public function importar(User $actor): bool
    {
        return $actor->esAdministrador();
    }
}
