<?php

use Illuminate\Support\Facades\Route;

// El backend es una API REST pura: la interfaz vive en el proyecto frontend.
Route::get('/', fn () => response()->json([
    'nombre' => config('app.name'),
    'api' => url('/api'),
    'salud' => url('/up'),
]));
