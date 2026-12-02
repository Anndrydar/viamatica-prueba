<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class VerificarSesionActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tokenActual = $user?->currentAccessToken();

        // Verificar que exista un usuario y un token persistente.
        if (!$user || !$tokenActual || !isset($tokenActual->token)) {
            return response()->json([
                'message' => 'Sesión no válida. Inicie sesión nuevamente.',
            ], 401);
        }

        $sesionValida = DB::transaction(function () use ($user, $tokenActual) {

            $sesion = DB::table('sesiones')
                ->where('usuario_id', $user->id)
                ->where('token_hash', $tokenActual->token)
                ->whereNull('cerrada_at')
                ->lockForUpdate()
                ->first();

            // No existe una sesión activa asociada al token.
            if (!$sesion) {
                $tokenActual->delete();

                return false;
            }

            // La sesión ya expiró.
            if (now()->greaterThanOrEqualTo($sesion->expira_at)) {

                DB::table('sesiones')
                    ->where('id', $sesion->id)
                    ->update([
                        'cerrada_at' => now(),
                        'motivo_cierre' => 'EXPIRADA',
                    ]);

                $tokenActual->delete();

                return false;
            }

            // La sesión continúa vigente.
            DB::table('sesiones')
                ->where('id', $sesion->id)
                ->update([
                    'ultima_actividad_at' => now(),
                ]);

            return true;
        });

        if (!$sesionValida) {
            return response()->json([
                'message' => 'La sesión ha expirado o ya no es válida. Inicie sesión nuevamente.',
            ], 401);
        }

        return $next($request);
    }
}