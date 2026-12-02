<?php

/*
 * Parametros de seguridad ajustables por entorno (specs 004 y 005).
 */
return [

    'sesion' => [
        // Expiracion absoluta desde el inicio de sesion.
        'duracion_horas' => (int) env('SESION_DURACION_HORAS', 8),

        // Cierre por falta de actividad: evita sesiones huerfanas
        // (spec 005: pestana cerrada sin cerrar sesion).
        'inactividad_minutos' => (int) env('SESION_INACTIVIDAD_MINUTOS', 30),
    ],

    // Spec 007: vigencia del enlace con el que un usuario importado crea su contraseña.
    'activacion' => [
        'horas' => (int) env('ACTIVACION_HORAS', 72),
    ],

    /*
     * Limites de solicitudes (spec 004). "intentos" por "minutos".
     * En produccion con varios servidores, CACHE_STORE debe ser compartido
     * (redis o database) para que los contadores sean globales.
     */
    'limites' => [
        // Fuerza bruta contra una cuenta concreta.
        'login_cuenta' => ['intentos' => (int) env('LIMITE_LOGIN_CUENTA', 5), 'minutos' => 1],
        // Un mismo origen probando muchas cuentas.
        'login_ip' => ['intentos' => (int) env('LIMITE_LOGIN_IP', 20), 'minutos' => 1],

        // Envio masivo de correos a una persona.
        'recuperacion_correo' => ['intentos' => (int) env('LIMITE_RECUPERACION_CORREO', 3), 'minutos' => 15],
        // Barrido de correos desde un mismo origen.
        'recuperacion_ip' => ['intentos' => (int) env('LIMITE_RECUPERACION_IP', 10), 'minutos' => 1],

        // Adivinar tokens de recuperacion.
        'restablecer_ip' => ['intentos' => (int) env('LIMITE_RESTABLECER_IP', 10), 'minutos' => 1],

        // Creacion masiva de cuentas.
        'registro_ip' => ['intentos' => (int) env('LIMITE_REGISTRO_IP', 10), 'minutos' => 1],

        // 1000 filas = 5 lotes de 200; deja margen para reintentos.
        'importacion_usuario' => ['intentos' => (int) env('LIMITE_IMPORTACION', 20), 'minutos' => 1],

        // Limite general del resto del API.
        'api_usuario' => ['intentos' => (int) env('LIMITE_API_USUARIO', 120), 'minutos' => 1],
        'api_ip' => ['intentos' => (int) env('LIMITE_API_IP', 60), 'minutos' => 1],
    ],

];
