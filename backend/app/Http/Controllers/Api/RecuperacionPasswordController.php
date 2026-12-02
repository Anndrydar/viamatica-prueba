<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestablecerPasswordRequest;
use App\Services\RecuperacionPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecuperacionPasswordController extends Controller
{
    public function __construct(
        private RecuperacionPasswordService $recuperacionService
    ) {
    }

    public function solicitar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $this->recuperacionService->solicitar(
            $request,
            $validated['email']
        );

        return response()->json([
            'message' => 'Si el correo está registrado, recibirás instrucciones para recuperar tu contraseña.',
        ]);
    }




public function restablecer(RestablecerPasswordRequest $request): JsonResponse
{
    $validated = $request->validated();

    $this->recuperacionService->restablecer(
        $validated['email'],
        $validated['token'],
        $validated['password']
    );

    return response()->json([
        'message' => 'La contraseña se ha restablecido correctamente.',
    ]);
}


}