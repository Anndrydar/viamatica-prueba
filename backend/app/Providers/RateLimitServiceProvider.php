<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Politica de limites de solicitudes (spec 004).
 *
 * - Los valores viven en config/seguridad.php (ajustables por entorno).
 * - Varias claves por operacion: por cuenta (fuerza bruta dirigida) y por IP
 *   (un origen probando muchas cuentas).
 * - Las claves se guardan con hash: el correo nunca queda en texto plano en la cache.
 * - Respuesta 429 uniforme con los segundos de espera, y aviso en el log.
 */
class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            $this->limite('login_cuenta', 'login', $request, mb_strtolower(trim((string) $request->input('login')))),
            $this->limite('login_ip', 'login', $request),
        ]);

        RateLimiter::for('recuperacion', fn (Request $request) => [
            $this->limite('recuperacion_correo', 'recuperacion', $request, mb_strtolower(trim((string) $request->input('email')))),
            $this->limite('recuperacion_ip', 'recuperacion', $request),
        ]);

        RateLimiter::for('restablecer', fn (Request $request) => $this->limite('restablecer_ip', 'restablecer', $request));

        RateLimiter::for('registro', fn (Request $request) => $this->limite('registro_ip', 'registro', $request));

        RateLimiter::for('importacion', fn (Request $request) => $this->limite(
            'importacion_usuario',
            'importacion',
            $request,
            (string) $request->user()?->id,
        ));

        // General: por usuario si esta autenticado; si no, por IP.
        RateLimiter::for('api', fn (Request $request) => $request->user()
            ? $this->limite('api_usuario', 'api', $request, (string) $request->user()->id)
            : $this->limite('api_ip', 'api', $request));
    }

    /**
     * Arma un limite desde la configuracion. Sin $identificador, la clave es solo la IP.
     */
    private function limite(string $config, string $limitador, Request $request, ?string $identificador = null): Limit
    {
        $valores = config("seguridad.limites.{$config}");

        $clave = $config . ':' . hash('sha256', ($identificador ?? '') . '|' . $request->ip());

        return Limit::perMinutes($valores['minutos'], $valores['intentos'])
            ->by($clave)
            ->response(fn (Request $request, array $headers) => $this->respuesta($limitador, $request, $headers));
    }

    private function respuesta(string $limitador, Request $request, array $headers): JsonResponse
    {
        $segundos = max(1, (int) ($headers['Retry-After'] ?? 60));

        // Sin datos sensibles: ni el correo ni el usuario intentado.
        Log::warning('Limite de solicitudes superado', [
            'limitador' => $limitador,
            'ip' => $request->ip(),
            'ruta' => $request->path(),
            'usuario_id' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => "Demasiadas solicitudes. Intenta nuevamente en {$segundos} segundos.",
            'retry_after' => $segundos,
        ], 429, $headers);
    }
}
