<?php

namespace App\Services;

use App\Models\User;
use App\Support\VigenciaSesion;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function login(Request $request, array $validated): array
    {
        return DB::transaction(function () use ($request, $validated) {

            $user = User::where(function ($query) use ($validated) {
                $query->where('email', $validated['login'])
                    ->orWhere('username', $validated['login']);
            })->lockForUpdate()->first();

            // Usuario inexistente.
            if (!$user) {
                $this->registrarAuditoria(
                    null,
                    null,
                    'LOGIN_FALLIDO',
                    'usuarios',
                    'ERROR',
                    'Intento de acceso con credenciales incorrectas',
                    $request
                );

                return [
                    'status' => 401,
                    'message' => 'Credenciales incorrectas.',
                ];
            }

            // Cuenta bloqueada.
            if ($user->bloqueado_at !== null) {
                $this->registrarAuditoria(
                    null,
                    $user->id,
                    'LOGIN_RECHAZADO',
                    'usuarios',
                    'BLOQUEADO',
                    'Intento de acceso a una cuenta bloqueada',
                    $request
                );

                return [
                    'status' => 423,
                    'message' => 'La cuenta esta bloqueada. Contacte con un administrador.',
                ];
            }

            // Cuenta desactivada.
            if (!$user->estado) {
                $this->registrarAuditoria(
                    null,
                    $user->id,
                    'LOGIN_RECHAZADO',
                    'usuarios',
                    'INACTIVO',
                    'Intento de acceso a una cuenta desactivada',
                    $request
                );

                return [
                    'status' => 403,
                    'message' => 'La cuenta esta desactivada.',
                ];
            }

            // Cuenta importada que su titular aún no activa (spec 007): nadie conoce
            // su contraseña. Mismo mensaje genérico (no revela que existe) y sin
            // sumar intentos, para que nadie pueda bloquearla antes de activarse.
            if ($user->activacion_pendiente) {
                $this->registrarAuditoria(
                    null,
                    $user->id,
                    'LOGIN_RECHAZADO',
                    'usuarios',
                    'PENDIENTE_ACTIVACION',
                    'Intento de acceso a una cuenta pendiente de activación',
                    $request
                );

                return [
                    'status' => 401,
                    'message' => 'Credenciales incorrectas.',
                ];
            }

            // Contraseña incorrecta.
            if (!Hash::check($validated['password'], $user->password)) {

                $user->intentos_fallidos++;

                if ($user->intentos_fallidos >= 3) {
                    $user->bloqueado_at = now();
                }

                $user->save();

                $bloqueado = $user->bloqueado_at !== null;

                $this->registrarAuditoria(
                    null,
                    $user->id,
                    'LOGIN_FALLIDO',
                    'usuarios',
                    $bloqueado ? 'BLOQUEADO' : 'ERROR',
                    'Contraseña incorrecta. Intentos: ' . $user->intentos_fallidos,
                    $request
                );

                return [
                    'status' => $bloqueado ? 423 : 401,
                    'message' => $bloqueado
                        ? 'Cuenta bloqueada por tres intentos fallidos.'
                        : 'Credenciales incorrectas.',
                ];
            }

            // Buscar una sesión todavía abierta.
            $sesionActiva = DB::table('sesiones')
                ->where('usuario_id', $user->id)
                ->whereNull('cerrada_at')
                ->lockForUpdate()
                ->first();

            // Una sesión vencida o inactiva ya no cuenta como activa: se cierra
            // aquí para que una pestaña cerrada no bloquee el acceso (spec 005).
            if ($sesionActiva && ($motivo = VigenciaSesion::motivoCierre($sesionActiva))) {
                $this->cerrarSesion($user, $sesionActiva, $motivo);
                $sesionActiva = null;
            }

            if ($sesionActiva) {
                // La contraseña ya fue verificada: el titular puede cerrar la otra
                // sesión y entrar aquí. Sigue existiendo una sola sesión activa.
                if (!empty($validated['cerrar_sesion_anterior'])) {
                    $this->cerrarSesion($user, $sesionActiva, 'REEMPLAZADA');

                    $this->registrarAuditoria(
                        $user->id,
                        $user->id,
                        'SESION_REEMPLAZADA',
                        'sesiones',
                        'EXITOSO',
                        'El titular cerró su sesión anterior para ingresar desde otro lugar.',
                        $request
                    );
                } else {
                    $this->registrarAuditoria(
                        null,
                        $user->id,
                        'LOGIN_RECHAZADO',
                        'sesiones',
                        'SESION_ACTIVA',
                        'El usuario ya tiene una sesión activa',
                        $request
                    );

                    // Solo se informa porque la contraseña es correcta (no filtra datos).
                    return [
                        'status' => 409,
                        'message' => 'Ya existe una sesión activa para este usuario.',
                        'puede_reemplazar' => true,
                        'sesion_activa' => [
                            'iniciada_at' => Carbon::parse($sesionActiva->iniciada_at)->toIso8601String(),
                        ],
                    ];
                }
            }

            // Login correcto.
            $user->intentos_fallidos = 0;
            $user->last_login_at = now();
            $user->save();

            // Crear token de Sanctum.
            $token = $user->createToken('sesion-web');

            // Guardar únicamente el hash del token.
            $tokenHash = $token->accessToken->token;

            $expiracion = now()->addHours(VigenciaSesion::horasDuracion());

            // Registrar sesión.
            DB::table('sesiones')->insert([
                'usuario_id' => $user->id,
                'token_hash' => $tokenHash,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'iniciada_at' => now(),
                'ultima_actividad_at' => now(),
                'expira_at' => $expiracion,
                'cerrada_at' => null,
                'motivo_cierre' => null,
            ]);

            $this->registrarAuditoria(
                $user->id,
                $user->id,
                'LOGIN_EXITOSO',
                'usuarios',
                'EXITOSO',
                'Inicio de sesión correcto',
                $request
            );

            return [
                'status' => 200,
                'message' => 'Inicio de sesión correcto.',
                'data' => [
                    'usuario' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'email' => $user->email,
                    ],
                    'token' => $token->plainTextToken,
                    'token_type' => 'Bearer',
                    'expires_at' => $expiracion->toDateTimeString(),
                    'inactividad_minutos' => VigenciaSesion::minutosInactividad(),
                ],
            ];
        });
    }

    public function logout(Request $request): void
    {
        $user = $request->user();
        $tokenActual = $user->currentAccessToken();

        DB::transaction(function () use ($request, $user, $tokenActual) {

            if ($tokenActual && isset($tokenActual->token)) {

                DB::table('sesiones')
                    ->where('usuario_id', $user->id)
                    ->where('token_hash', $tokenActual->token)
                    ->whereNull('cerrada_at')
                    ->update([
                        'cerrada_at' => now(),
                        'motivo_cierre' => 'CIERRE_MANUAL',
                    ]);

                $tokenActual->delete();
            }

            $this->registrarAuditoria(
                $user->id,
                $user->id,
                'LOGOUT',
                'usuarios',
                'EXITOSO',
                'Cierre de sesión correcto',
                $request
            );
        });
    }

    /**
     * Cierra una sesión y revoca su token. Debe llamarse dentro de la transacción.
     */
    private function cerrarSesion(User $user, object $sesion, string $motivo): void
    {
        DB::table('sesiones')
            ->where('id', $sesion->id)
            ->update([
                'cerrada_at' => now(),
                'motivo_cierre' => $motivo,
            ]);

        $user->tokens()
            ->where('token', $sesion->token_hash)
            ->delete();
    }

    private function registrarAuditoria(
        ?int $actorId,
        ?int $usuarioId,
        string $accion,
        string $entidad,
        string $resultado,
        string $descripcion,
        Request $request
    ): void {
        DB::table('auditorias')->insert([
            'actor_usuario_id' => $actorId,
            'usuario_afectado_id' => $usuarioId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $usuarioId ? (string) $usuarioId : null,
            'resultado' => $resultado,
            'descripcion' => $descripcion,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}