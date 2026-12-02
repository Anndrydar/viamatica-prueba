<?php

namespace App\Services;

use App\Mail\ActivacionCuentaMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Spec 007: activacion de cuentas importadas.
 *
 * Reutiliza la tabla de tokens de recuperacion (tipo = ACTIVACION): token
 * aleatorio de 64 caracteres, solo se guarda su SHA-256 y es de un solo uso.
 * El titular crea su contrasena desde el enlace; nadie mas la conoce.
 */
class ActivacionCuentaService
{
    public const TIPO = 'ACTIVACION';

    public function __construct(
        private AuditoriaService $auditoria,
    ) {}

    /**
     * Emite un enlace nuevo (invalida los anteriores) y envia el correo.
     * Devuelve false si el correo no se pudo enviar: la cuenta sigue creada y
     * el administrador puede reenviar el enlace.
     */
    public function enviar(User $usuario): bool
    {
        $token = Str::random(64);
        $horas = max(1, (int) config('seguridad.activacion.horas', 72));

        DB::transaction(function () use ($usuario, $token, $horas) {
            DB::table('recuperaciones_password')
                ->where('usuario_id', $usuario->id)
                ->where('tipo', self::TIPO)
                ->whereNull('usado_at')
                ->update(['usado_at' => now(), 'updated_at' => now()]);

            DB::table('recuperaciones_password')->insert([
                'usuario_id' => $usuario->id,
                'tipo' => self::TIPO,
                'token_hash' => hash('sha256', $token),
                'expira_at' => now()->addHours($horas),
                'usado_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $url = rtrim(config('app.frontend_url'), '/') . '/activar-cuenta?' . http_build_query([
            'token' => $token,
            'email' => $usuario->email,
        ]);

        // El correo se envia fuera de la transaccion: si el servidor de correo
        // falla, el token ya quedo guardado y no se revierte nada.
        try {
            Mail::to($usuario->email)->send(new ActivacionCuentaMail(
                $usuario->persona()->value('nombres') ?? $usuario->username,
                $usuario->username,
                $url,
                $horas,
            ));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Reenvio solicitado por un administrador (RF-8).
     */
    public function reenviar(User $usuario, User $actor): bool
    {
        if (!$usuario->activacion_pendiente) {
            throw ValidationException::withMessages([
                'usuario' => 'La cuenta ya está activada.',
            ]);
        }

        $enviado = $this->enviar($usuario);

        $this->auditoria->registrar(
            'REENVIO_ACTIVACION',
            $enviado ? 'EXITOSO' : 'ERROR',
            $enviado ? 'Se reenvió el enlace de activación.' : 'No se pudo enviar el correo de activación.',
            $actor->id,
            $usuario->id,
        );

        return $enviado;
    }
}
