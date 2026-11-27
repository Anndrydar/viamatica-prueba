<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdministracionController extends Controller
{
    public function desbloquear(Request $request, User $usuario)
    {
        // Comprobar que quien solicita sea administrador.
        if (!$request->user()->roles()->where('nombre', 'Administrador')->exists()) {
            return response()->json([
                'message' => 'No tienes permisos para realizar esta acción.'
            ], 403);
        }

        if (!$usuario->bloqueado_at) {
            return response()->json([
                'message' => 'La cuenta no está bloqueada.'
            ], 422);
        }

        DB::transaction(function () use ($usuario, $request) {

            $usuario->intentos_fallidos = 0;
            $usuario->bloqueado_at = null;
            $usuario->save();

            DB::table('auditorias')->insert([
                'actor_usuario_id' => $request->user()->id,
                'usuario_afectado_id' => $usuario->id,
                'accion' => 'DESBLOQUEO_CUENTA',
                'entidad' => 'usuarios',
                'entidad_id' => (string) $usuario->id,
                'resultado' => 'EXITOSO',
                'descripcion' => 'Cuenta desbloqueada por un administrador.',
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Cuenta desbloqueada correctamente.'
        ]);
    }
}