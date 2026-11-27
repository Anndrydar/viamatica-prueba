<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdministracionController extends Controller
{
    public function __construct(
        private UsuarioService $usuarioService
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
}
