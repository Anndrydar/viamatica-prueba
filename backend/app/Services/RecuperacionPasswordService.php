<?php

namespace App\Services;

use App\Mail\RecuperacionPasswordMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecuperacionPasswordService
{
    public function solicitar(Request $request, string $email): void
    {
        $datosCorreo = DB::transaction(function () use ($email) {
            $usuario = User::where('email', $email)
                ->lockForUpdate()
                ->first();

            if (!$usuario) {
                return null;
            }

            DB::table('recuperaciones_password')
                ->where('usuario_id', $usuario->id)
                ->whereNull('usado_at')
                ->update([
                    'usado_at' => now(),
                    'updated_at' => now(),
                ]);

            $token = Str::random(64);

            DB::table('recuperaciones_password')->insert([
                'usuario_id' => $usuario->id,
                'token_hash' => hash('sha256', $token),
                'expira_at' => now()->addMinutes(15),
                'usado_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $nombre = $usuario->persona()->value('nombres') ?? 'Usuario';

            // El enlace apunta al frontend (React), que consume la API.
            $url = rtrim(config('app.frontend_url'), '/') . '/restablecer-password?' . http_build_query([
                'token' => $token,
                'email' => $usuario->email,
            ]);

            return [
                'email' => $usuario->email,
                'nombre' => $nombre,
                'url' => $url,
            ];
        });

        if ($datosCorreo !== null) {
            Mail::to($datosCorreo['email'])->send(
                new RecuperacionPasswordMail(
                    $datosCorreo['nombre'],
                    $datosCorreo['url']
                )
            );
        }
    }

    /**
     * Spec 007 (RF-10): consulta, sin modificar nada, si un enlace de
     * recuperacion o activacion sigue vigente. La misma condicion que usa
     * restablecer(): token correcto, sin usar y no vencido.
     */
    public function enlaceVigente(string $email, string $token): bool
    {
        $usuarioId = User::where('email', $email)->value('id');

        return $usuarioId !== null && DB::table('recuperaciones_password')
            ->where('usuario_id', $usuarioId)
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('usado_at')
            ->where('expira_at', '>', now())
            ->exists();
    }

    public function restablecer(
        string $email,
        string $token,
        string $password
    ): void {
        DB::transaction(function () use ($email, $token, $password) {

            $usuario = User::where('email', $email)
                ->lockForUpdate()
                ->first();

            if (!$usuario) {
                throw ValidationException::withMessages([
                    'token' => 'El enlace no es válido, ya se usó o venció.',
                ]);
            }

            $recuperacion = DB::table('recuperaciones_password')
                ->where('usuario_id', $usuario->id)
                ->where('token_hash', hash('sha256', $token))
                ->whereNull('usado_at')
                ->where('expira_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$recuperacion) {
                throw ValidationException::withMessages([
                    'token' => 'El enlace no es válido, ya se usó o venció.',
                ]);
            }

            // Actualizar contraseña. Si la cuenta era importada y estaba pendiente,
            // el titular acaba de crear su contraseña: queda activada (spec 007).
            $seActiva = $usuario->activacion_pendiente;
            $usuario->password = $password;
            $usuario->activacion_pendiente = false;
            $usuario->save();

            if ($seActiva) {
                DB::table('auditorias')->insert([
                    'actor_usuario_id' => $usuario->id,
                    'usuario_afectado_id' => $usuario->id,
                    'accion' => 'CUENTA_ACTIVADA',
                    'entidad' => 'usuarios',
                    'entidad_id' => $usuario->id,
                    'resultado' => 'EXITOSO',
                    'descripcion' => 'El titular creó su contraseña y activó su cuenta importada.',
                    'ip' => null,
                    'user_agent' => 'API',
                    'created_at' => now(),
                ]);
            }

            // Marcar token como utilizado.
            DB::table('recuperaciones_password')
                ->where('id', $recuperacion->id)
                ->update([
                    'usado_at' => now(),
                    'updated_at' => now(),
                ]);

            // Cerrar sesiones activas.
            DB::table('sesiones')
                ->where('usuario_id', $usuario->id)
                ->whereNull('cerrada_at')
                ->update([
                    'cerrada_at' => now(),
                    'motivo_cierre' => 'RECUPERACION_PASSWORD',
                ]);

            // Revocar tokens de Sanctum.
            $usuario->tokens()->delete();

            // Auditoría.
            DB::table('auditorias')->insert([
                'actor_usuario_id' => $usuario->id,
                'usuario_afectado_id' => $usuario->id,
                'accion' => 'RECUPERAR_PASSWORD',
                'entidad' => 'usuarios',
                'entidad_id' => $usuario->id,
                'resultado' => 'EXITOSO',
                'descripcion' => 'Contraseña restablecida mediante recuperación.',
                'ip' => null,
                'user_agent' => 'API',
                'created_at' => now(),
            ]);
        });
    }
}