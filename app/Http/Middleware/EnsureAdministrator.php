<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (!$usuario || !$usuario->roles()->where('nombre', 'Administrador')->exists()) {
            return response()->json([
                'message' => 'No tienes permisos para realizar esta operacion.',
            ], 403);
        }

        return $next($request);
    }
}
