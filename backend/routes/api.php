<?php

use App\Http\Controllers\Api\AdministracionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ImportacionController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\RecuperacionPasswordController;
use App\Http\Controllers\Api\RegistroController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

// Rutas publicas. Cada una con su limitador (spec 004, RateLimitServiceProvider).
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::post('/registro', [RegistroController::class, 'store'])
    ->middleware('throttle:registro')
    ->name('registro');

Route::post('/recuperar-password', [RecuperacionPasswordController::class, 'solicitar'])
    ->middleware('throttle:recuperacion');

Route::post('/restablecer-password', [RecuperacionPasswordController::class, 'restablecer'])
    ->middleware('throttle:restablecer');

// Spec 007: comprobar si un enlace sigue vigente antes de mostrar el formulario.
Route::post('/verificar-enlace', [RecuperacionPasswordController::class, 'verificar'])
    ->middleware('throttle:restablecer');

// Rutas autenticadas: la autorizacion fina se resuelve con UsuarioPolicy.
// throttle:api va despues de auth (limite por usuario) y antes de sesion.activa
// (rechaza el abuso antes de abrir una transaccion en la base de datos).
Route::middleware(['auth:sanctum', 'throttle:api', 'sesion.activa'])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // Bienvenida (todos los roles) y menu segun rol.
    Route::get('/user', [PerfilController::class, 'show']);
    Route::get('/perfil', [PerfilController::class, 'show']);
    Route::get('/menu', [PerfilController::class, 'menu']);

    Route::post('/usuarios/importar', [ImportacionController::class, 'store'])
        ->middleware('throttle:importacion');

    Route::apiResource('usuarios', UsuarioController::class)
        ->parameters(['usuarios' => 'usuario']);

    Route::post('/usuarios/{usuario}/desbloquear', [AdministracionController::class, 'desbloquear']);
    Route::post('/usuarios/{usuario}/reenviar-activacion', [AdministracionController::class, 'reenviarActivacion']);

    // Indicadores calculados en el servidor (solo administrador).
    Route::get('/dashboard', DashboardController::class)->middleware('admin');
});
