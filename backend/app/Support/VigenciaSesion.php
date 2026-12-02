<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Regla unica de vigencia de una sesion (spec 005).
 * La usan el login y el middleware para decidir lo mismo.
 */
class VigenciaSesion
{
    public const EXPIRADA = 'EXPIRADA';
    public const INACTIVIDAD = 'INACTIVIDAD';

    /**
     * Devuelve el motivo por el que la sesion ya no es valida, o null si sigue vigente.
     */
    public static function motivoCierre(object $sesion, ?CarbonInterface $ahora = null): ?string
    {
        $ahora ??= now();

        if ($ahora->greaterThanOrEqualTo(Carbon::parse($sesion->expira_at))) {
            return self::EXPIRADA;
        }

        $ultimaActividad = Carbon::parse($sesion->ultima_actividad_at ?? $sesion->iniciada_at);
        $limite = $ultimaActividad->copy()->addMinutes(self::minutosInactividad());

        if ($ahora->greaterThanOrEqualTo($limite)) {
            return self::INACTIVIDAD;
        }

        return null;
    }

    public static function minutosInactividad(): int
    {
        return max(1, (int) config('seguridad.sesion.inactividad_minutos', 30));
    }

    public static function horasDuracion(): int
    {
        return max(1, (int) config('seguridad.sesion.duracion_horas', 8));
    }

    public static function mensaje(?string $motivo): string
    {
        return match ($motivo) {
            self::INACTIVIDAD => 'Tu sesión se cerró por inactividad. Inicia sesión nuevamente.',
            self::EXPIRADA => 'Tu sesión expiró. Inicia sesión nuevamente.',
            default => 'La sesión ya no es válida. Inicia sesión nuevamente.',
        };
    }
}
