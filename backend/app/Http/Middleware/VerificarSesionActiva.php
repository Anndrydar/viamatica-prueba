<?php

namespace App\Http\Middleware;

use App\Support\VigenciaSesion;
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

        // null = sesión vigente; texto = motivo por el que se rechaza.
        $motivoRechazo = DB::transaction(function () use ($user, $tokenActual) {

            $sesion = DB::table('sesiones')
                ->where('usuario_id', $user->id)
                ->where('token_hash', $tokenActual->token)
                ->whereNull('cerrada_at')
                ->lockForUpdate()
                ->first();

            // No existe una sesión activa asociada al token (cerrada o reemplazada).
            if (!$sesion) {
                $tokenActual->delete();

                return 'NO_VALIDA';
            }

            // Expiración absoluta o por inactividad (misma regla que el login).
            if ($motivo = VigenciaSesion::motivoCierre($sesion)) {
                DB::table('sesiones')
                    ->where('id', $sesion->id)
                    ->update([
                        'cerrada_at' => now(),
                        'motivo_cierre' => $motivo,
                    ]);

                $tokenActual->delete();

                return $motivo;
            }

            // La sesión continúa vigente: se renueva la actividad.
            DB::table('sesiones')
                ->where('id', $sesion->id)
                ->update([
                    'ultima_actividad_at' => now(),
                ]);

            return null;
        });

        if ($motivoRechazo !== null) {
            return response()->json([
                'message' => VigenciaSesion::mensaje($motivoRechazo),
                'motivo' => $motivoRechazo,
            ], 401);
        }

        return $next($request);
    }
}