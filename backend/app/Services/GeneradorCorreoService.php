<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GeneradorCorreoService
{
    public function generar(string $nombres, string $apellidos): string
    {
        $partesNombres = preg_split('/\s+/', trim($nombres));
        $partesApellidos = preg_split('/\s+/', trim($apellidos));

        $inicialNombre = mb_substr($partesNombres[0], 0, 1);

        $primerApellido = $partesApellidos[0];

        $inicialSegundoApellido = count($partesApellidos) > 1
            ? mb_substr($partesApellidos[1], 0, 1)
            : '';

        $baseEmail = Str::lower(
            Str::ascii(
                $inicialNombre .
                $primerApellido .
                $inicialSegundoApellido
            )
        );

        // Bloqueo transaccional para evitar duplicados concurrentes.
        DB::select(
            'SELECT pg_advisory_xact_lock(hashtext(?))',
            [$baseEmail]
        );

        $email = $baseEmail . '@mail.com';
        $contador = 1;

        while (User::where('email', $email)->exists()) {
            $email = $baseEmail . $contador . '@mail.com';
            $contador++;
        }

        return $email;
    }
}
