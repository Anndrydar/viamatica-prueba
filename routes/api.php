
<?php

use App\Http\Controllers\Api\RegistroController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdministracionController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\RecuperacionPasswordController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Consultar usuario autenticado
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'sesion.activa']);

// Rutas publicas
Route::post('/login', [AuthController::class, 'login']);
Route::post('/registro', [RegistroController::class, 'store']);
Route::post('/recuperar-password', 
[RecuperacionPasswordController::class, 'solicitar']);
Route::post('/restablecer-password', [
    RecuperacionPasswordController::class,
    'restablecer'
]);

// Rutas protegidas para cualquier usuario autenticado
Route::middleware('auth:sanctum', 'sesion.activa')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post(
        '/usuarios/{usuario}/desbloquear',
        [AdministracionController::class, 'desbloquear']
    );

});

// Rutas exclusivas para administradores
Route::middleware(['auth:sanctum', 'sesion.activa' 
, 'admin'])->group(function () {

    Route::get('/usuarios', [UsuarioController::class, 'index']);

    Route::post('/usuarios', [UsuarioController::class, 'store']);

    Route::get('/usuarios/{usuario}', [UsuarioController::class, 'show']);

    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update']);

    Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy']);

});