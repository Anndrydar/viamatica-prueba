<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrato publico del usuario. Nunca expone password ni tokens.
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'estado' => $this->estado,
            'bloqueado' => $this->bloqueado_at !== null,
            // Spec 007: cuenta importada cuyo titular aún no crea su contraseña.
            'pendiente_activacion' => (bool) $this->activacion_pendiente,
            'bloqueado_at' => $this->bloqueado_at?->toIso8601String(),
            'intentos_fallidos' => $this->intentos_fallidos,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('nombre')->values()),
            // Spec 002: tipo de usuario visible para todas las cuentas
            // ("Administrador" o "Usuario"; null solo en un caso anomalo sin rol).
            'tipo_usuario' => $this->whenLoaded('roles', fn () => $this->tipoUsuario()),
            'es_administrador' => $this->whenLoaded(
                'roles',
                fn () => $this->roles->contains('nombre', 'Administrador')
            ),
            'persona' => $this->whenLoaded('persona', fn () => $this->persona ? [
                'id' => $this->persona->id,
                'nombres' => $this->persona->nombres,
                'apellidos' => $this->persona->apellidos,
                'identificacion' => $this->persona->identificacion,
                'fecha_nacimiento' => $this->persona->fecha_nacimiento?->toDateString(),
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
