<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Registro centralizado de auditoria.
 * Solo guarda los nombres de los campos modificados, nunca valores
 * sensibles (password, tokens).
 */
class AuditoriaService
{
    private const CAMPOS_SECRETOS = ['password', 'password_confirmation', 'token', 'token_hash'];

    public function registrar(
        string $accion,
        string $resultado,
        string $descripcion,
        ?int $actorId = null,
        ?int $usuarioAfectadoId = null,
        string $entidad = 'usuarios',
    ): void {
        $request = request();

        DB::table('auditorias')->insert([
            'actor_usuario_id' => $actorId,
            'usuario_afectado_id' => $usuarioAfectadoId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $usuarioAfectadoId ? (string) $usuarioAfectadoId : null,
            'resultado' => $resultado,
            'descripcion' => mb_substr($descripcion, 0, 1000),
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    public function describirCambios(array $campos): string
    {
        $visibles = array_map(
            fn ($campo) => in_array($campo, self::CAMPOS_SECRETOS, true) ? 'password(***)' : $campo,
            $campos
        );

        return 'Campos modificados: ' . (empty($visibles) ? 'ninguno' : implode(', ', $visibles));
    }
}
