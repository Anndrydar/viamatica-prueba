<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportarUsuariosRequest;
use App\Services\ImportacionUsuariosService;
use Illuminate\Http\JsonResponse;

/**
 * Spec 003: recibe filas JSON ya interpretadas en el navegador.
 * El servidor no recibe ni lee archivos.
 */
class ImportacionController extends Controller
{
    public function __construct(
        private ImportacionUsuariosService $importacionService
    ) {}

    public function store(ImportarUsuariosRequest $request): JsonResponse
    {
        $resultado = $this->importacionService->importarFilas(
            $request->validated('filas'),
            $request->user()
        );

        return response()->json([
            'message' => 'Lote procesado.',
            'data' => $resultado,
        ]);
    }
}
