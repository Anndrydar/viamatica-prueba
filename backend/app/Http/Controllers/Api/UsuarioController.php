<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListarUsuariosRequest;
use App\Http\Requests\StoreUsuarioRequest;
use App\Http\Requests\UpdateUsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Capa HTTP: valida (FormRequest), autoriza (Policy) y delega en UsuarioService.
 */
class UsuarioController extends Controller
{
    public function __construct(
        private UsuarioService $usuarioService
    ) {}

    public function index(ListarUsuariosRequest $request): JsonResponse
    {
        $usuarios = $this->usuarioService
            ->listar($request->validated())
            ->through(fn (User $usuario) => new UsuarioResource($usuario));

        return response()->json($usuarios);
    }

    public function show(Request $request, User $usuario): JsonResponse
    {
        Gate::authorize('view', $usuario);

        return response()->json([
            'data' => new UsuarioResource($this->usuarioService->consultar($usuario)),
        ]);
    }

    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $usuario = $this->usuarioService->crear($request->validated(), $request->user());

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'data' => new UsuarioResource($usuario),
        ], 201);
    }

    public function update(UpdateUsuarioRequest $request, User $usuario): JsonResponse
    {
        $usuario = $this->usuarioService->actualizar(
            $usuario,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'data' => new UsuarioResource($usuario),
        ]);
    }

    public function destroy(Request $request, User $usuario): JsonResponse
    {
        Gate::authorize('delete', $usuario);

        $this->usuarioService->eliminar($usuario, $request->user());

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }
}
