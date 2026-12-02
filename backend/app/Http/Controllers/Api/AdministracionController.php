<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivacionCuentaService;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdministracionController extends Controller
{
    public function __construct(
        private UsuarioService $usuarioService,
        private ActivacionCuentaService $activacionService,
    ) {}

    public function desbloquear(Request $request, User $usuario): JsonResponse
    {
        Gate::authorize('desbloquear', $usuario);

        if (!$this->usuarioService->desbloquear($usuario, $request->user())) {
            return response()->json([
                'message' => 'La cuenta no está bloqueada.',
            ], 422);
        }

        return response()->json([
            'message' => 'Cuenta desbloqueada correctamente.',
        ]);
    }

    /**
     * Spec 007 (RF-8): nuevo enlace de activacion; invalida los anteriores.
     */
    public function reenviarActivacion(Request $request, User $usuario): JsonResponse
    {
        Gate::authorize('reenviarActivacion', $usuario);

        $enviado = $this->activacionService->reenviar($usuario, $request->user());

        return $enviado
            ? response()->json(['message' => "Enlace de activación reenviado a {$usuario->email}."])
            : response()->json(['message' => 'No se pudo enviar el correo. Intenta nuevamente en unos minutos.'], 503);
    }
}
