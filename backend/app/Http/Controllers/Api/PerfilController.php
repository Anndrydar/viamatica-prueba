<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UsuarioResource;
use App\Services\PerfilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function __construct(
        private PerfilService $perfilService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $datos = $this->perfilService->bienvenida($request->user());

        return response()->json([
            'data' => [
                'usuario' => new UsuarioResource($datos['usuario']),
                'ultima_sesion' => $datos['ultima_sesion'],
                'intentos_fallidos' => $datos['intentos_fallidos'],
                'sesion' => $this->perfilService->sesionActual($request),
            ],
        ]);
    }

    public function menu(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->perfilService->menu($request->user()),
        ]);
    }
}
