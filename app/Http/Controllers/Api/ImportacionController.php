<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ImportacionUsuariosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ImportacionController extends Controller
{
    public function __construct(
        private ImportacionUsuariosService $importacionService
    ) {}

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('importar', User::class);

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $resultado = $this->importacionService->importar(
            $request->file('archivo'),
            $request->user()
        );

        return response()->json([
            'message' => 'Archivo procesado.',
            'data' => $resultado,
        ]);
    }
}
