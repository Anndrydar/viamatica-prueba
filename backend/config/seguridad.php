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

];
