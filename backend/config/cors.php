<?php

/*
 * CORS: el frontend (React) es un proyecto separado que puede publicarse en
 * otro dominio. Solo se aceptan los origenes declarados en FRONTEND_URL
 * (separados por coma), nunca "*".
 *
 * La autenticacion usa tokens Bearer (no cookies), por eso
 * supports_credentials es false.
 */
return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('FRONTEND_URL', 'http://localhost:5173'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],

    // Permite al frontend leer cuantos segundos esperar tras un 429.
    'exposed_headers' => ['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'],

    'max_age' => 3600,

    'supports_credentials' => false,

];
