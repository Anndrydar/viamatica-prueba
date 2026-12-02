<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUsuarioRequest;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;

class RegistroController extends Controller
{
    public function __construct(
        private UsuarioService $usuarioService
    ) {}

    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $usuario = $this->usuarioService->crear($request->validated());

        return response()->json([
            'message' => 'Persona y usuario registrados correctamente.',
            'data' => [
                'persona' => [
                    'id' => $usuario->persona->id,
                    'nombres' => $usuario->persona->nombres,
                    'apellidos' => $usuario->persona->apellidos,
                    'identificacion' => $usuario->persona->identificacion,
                ],
                'usuario' => [
                    'id' => $usuario->id,
                    'username' => $usuario->username,
                    'email' => $usuario->email,
                    'estado' => $usuario->estado,
                ],
            ],
        ], 201);
    }
}
