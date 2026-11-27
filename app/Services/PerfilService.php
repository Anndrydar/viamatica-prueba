<?php

namespace App\Services;

use App\Models\Opcion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PerfilService
{
    /**
     * Datos para la pantalla de bienvenida: usuario, ultima sesion
     * (la anterior a la actual) e intentos fallidos recientes.
     */
    public function bienvenida(User $usuario): array
    {
        $usuario->loadMissing(['persona', 'roles']);

        $ultimaSesion = DB::table('sesiones')
            ->where('usuario_id', $usuario->id)
            ->orderByDesc('iniciada_at')
            ->skip(1)
            ->first(['iniciada_at', 'cerrada_at', 'motivo_cierre', 'ip']);

        $intentosFallidos = DB::table('auditorias')
            ->where('usuario_afectado_id', $usuario->id)
            ->where('accion', 'LOGIN_FALLIDO')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['created_at', 'resultado', 'ip']);

        return [
            'usuario' => $usuario,
            'ultima_sesion' => $ultimaSesion,
            'intentos_fallidos' => [
                'consecutivos' => $usuario->intentos_fallidos,
                'total' => DB::table('auditorias')
                    ->where('usuario_afectado_id', $usuario->id)
                    ->where('accion', 'LOGIN_FALLIDO')
                    ->count(),
                'recientes' => $intentosFallidos,
            ],
        ];
    }

    /**
     * Menu cargado desde la base de datos segun los roles del usuario.
     * Se resuelve en dos consultas (opciones + hijos) para evitar N+1.
     */
    public function menu(User $usuario): array
    {
        $rolIds = $usuario->roles()->pluck('roles.id');

        $filtroRol = fn ($q) => $q->whereIn('roles.id', $rolIds);

        return Opcion::query()
            ->where('estado', true)
            ->whereNull('parent_id')
            ->whereHas('roles', $filtroRol)
            ->with(['hijos' => fn ($q) => $q
                ->where('estado', true)
                ->whereHas('roles', $filtroRol)
                ->orderBy('orden')])
            ->orderBy('orden')
            ->get()
            ->map(fn (Opcion $opcion) => [
                'id' => $opcion->id,
                'nombre' => $opcion->nombre,
                'url' => $opcion->url,
                'icono' => $opcion->icono,
                'hijos' => $opcion->hijos->map(fn (Opcion $hijo) => [
                    'id' => $hijo->id,
                    'nombre' => $hijo->nombre,
                    'url' => $hijo->url,
                    'icono' => $hijo->icono,
                ])->values(),
            ])
            ->values()
            ->all();
    }
}
