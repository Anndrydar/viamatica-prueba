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

// Rutas publicas (con limite de solicitudes)
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::post('/registro', [RegistroController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('registro');

Route::middleware('throttle:recuperacion')->group(function () {
    Route::post('/recuperar-password', [RecuperacionPasswordController::class, 'solicitar']);
    Route::post('/restablecer-password', [RecuperacionPasswordController::class, 'restablecer']);
});

// Rutas autenticadas: la autorizacion fina se resuelve con UsuarioPolicy.
Route::middleware(['auth:sanctum', 'sesion.activa'])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // Bienvenida (todos los roles) y menu segun rol.
    Route::get('/user', [PerfilController::class, 'show']);
    Route::get('/perfil', [PerfilController::class, 'show']);
    Route::get('/menu', [PerfilController::class, 'menu']);

    Route::post('/usuarios/importar', [ImportacionController::class, 'store'])
        ->middleware('throttle:5,1');

    Route::apiResource('usuarios', UsuarioController::class)
        ->parameters(['usuarios' => 'usuario']);

    Route::post('/usuarios/{usuario}/desbloquear', [AdministracionController::class, 'desbloquear']);

    // Indicadores calculados en el servidor (solo administrador).
    Route::get('/dashboard', DashboardController::class)->middleware('admin');
});
