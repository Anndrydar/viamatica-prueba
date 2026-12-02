<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\VerificarSesionActiva;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdministrator::class,
            'sesion.activa' => VerificarSesionActiva::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Respuestas de error consistentes: siempre { message } y sin detalles internos.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Recurso no encontrado.'], 404);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'No tienes permisos para realizar esta acción.'], 403);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'No autenticado. Inicie sesión.'], 401);
            }
        });

        // Respaldo: los limitadores de RateLimitServiceProvider ya responden con
        // este mismo formato; esto cubre cualquier otro throttle (spec 004, RF-3).
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                $segundos = max(1, (int) ($e->getHeaders()['Retry-After'] ?? 60));

                return response()->json([
                    'message' => "Demasiadas solicitudes. Intenta nuevamente en {$segundos} segundos.",
                    'retry_after' => $segundos,
                ], 429, $e->getHeaders());
            }
        });

        // Violacion de unicidad (ej. carrera entre solicitudes concurrentes).
        // Laravel la detecta en PostgreSQL, MySQL y SQL Server por igual.
        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'El registro ya existe.'], 409);
            }
        });
    })->create();
