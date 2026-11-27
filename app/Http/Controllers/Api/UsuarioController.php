<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\GeneradorCorreoService;

class UsuarioController extends Controller
{
    public function __construct(
        private UsuarioService $usuarioService
    ) {}

    /**
     * Listar usuarios con búsqueda y paginación.
     */
    public function index(Request $request)
    {
        
$filtros = $request->validate([
    'buscar' => ['nullable', 'string', 'max:100'],
    'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
    'ordenar_por' => [
        'sometimes',
        'string',
        Rule::in(['id', 'username', 'email', 'created_at']),
    ],
    'direccion' => [
        'sometimes',
        'string',
        Rule::in(['asc', 'desc']),
    ],
]);

        $usuarios = $this->usuarioService->listar($filtros);

        return response()->json($usuarios);
    }

    /**
     * Consultar un usuario.
     */
    public function show(User $usuario)
    {
        $usuario = $this->usuarioService->consultar($usuario);

        return response()->json([
            'data' => $usuario,
        ]);
    }

    /**
     * Crear usuario y persona.
     */
    public function store(
    Request $request,
    GeneradorCorreoService $generadorCorreo
) {
    $validated = $request->validate([
        'nombres' => ['required', 'string', 'max:150'],
        'apellidos' => ['required', 'string', 'max:150'],
        'identificacion' => [
            'required',
            'regex:/^(?!.*(\d)\1{3})\d{10}$/',
            'unique:personas,identificacion',
        ],
        'fecha_nacimiento' => [
            'nullable',
            'date',
            'before:today',
        ],
        'username' => [
            'required',
            'string',
            'min:8',
            'max:20',
            'regex:/^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]+$/',
            'unique:usuarios,username',
        ],
        'password' => [
            'required',
            'string',
            'min:8',
            'regex:/^(?=.*[A-Z])(?=.*[^A-Za-z0-9\s])\S{8,}$/',
        ],
    ]);

    $usuario = $this->usuarioService->crear(
        $validated,
        $generadorCorreo
    );

    return response()->json([
        'message' => 'Usuario creado correctamente.',
        'data' => $usuario,
    ], 201);
}

    /**
     * Actualizar persona y usuario.
     */
    public function update(Request $request, User $usuario)
    {
        $datos = $request->validate([
            'nombres' => ['sometimes', 'required', 'string', 'max:150'],
            'apellidos' => ['sometimes', 'required', 'string', 'max:150'],
            'identificacion' => [
                'sometimes',
                'required',
                'digits:10',
                'regex:/^(?!.*(\d)\1{3})\d{10}$/',
                Rule::unique('personas', 'identificacion')
                    ->ignore($usuario->persona_id),
            ],
            'fecha_nacimiento' => [
                'sometimes',
                'nullable',
                'date',
                'before:today',
            ],
            'username' => [
                'sometimes',
                'required',
                'string',
                'min:8',
                'max:20',
                'regex:/^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]+$/',
                Rule::unique('usuarios', 'username')
                    ->ignore($usuario->id),
            ],
            'password' => [
                'sometimes',
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Z])(?=.*[^A-Za-z0-9\s])\S{8,}$/',
            ],
            'estado' => ['sometimes', 'boolean'],
        ]);

        $usuario = $this->usuarioService->actualizar(
            $usuario,
            $datos
        );

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'data' => $usuario,
        ]);
    }

    /**
     * Borrado lógico.
     */
    public function destroy(User $usuario)
    {
        $this->usuarioService->eliminar($usuario);

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }
}
