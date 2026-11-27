<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistroController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombres' => ['required', 'string', 'max:150'],
            'apellidos' => ['required', 'string', 'max:150'],

            'identificacion' => [
                'required',
                'regex:/^(?!.*(\d)\1{3})\d{10}$/',
                'unique:personas,identificacion',
            ],

            'fecha_nacimiento' => [
                'nullable',
                'date',
                'before:today',
            ],

            'username' => [
                'required',
                'string',
                'min:8',
                'max:20',
                'regex:/^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]+$/',
                'unique:usuarios,username',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Z])(?=.*[^A-Za-z0-9\s])\S{8,}$/',
            ],
        ], [
            'identificacion.regex' =>
                'La identificación debe tener 10 dígitos y no puede contener cuatro dígitos iguales consecutivos.',

            'username.regex' =>
                'El username debe tener letras y números, al menos una mayúscula y entre 8 y 20 caracteres.',

            'password.regex' =>
                'La contraseña debe tener al menos una mayúscula, un símbolo y no contener espacios.',
        ]);

        $nombres = trim($validated['nombres']);
        $apellidos = trim($validated['apellidos']);

        // Generar la base del correo electronico
        $partesNombres = preg_split('/\s+/', $nombres);
        $partesApellidos = preg_split('/\s+/', $apellidos);

        $inicialNombre = mb_substr($partesNombres[0], 0, 1);

        $primerApellido = $partesApellidos[0];

        $inicialSegundoApellido = count($partesApellidos) > 1
            ? mb_substr(end($partesApellidos), 0, 1)
            : '';

        $baseEmail = Str::lower(
            Str::ascii($inicialNombre . $primerApellido . $inicialSegundoApellido)
        );

        // Evitar correos duplicados incluso ante registros simultaneos
        $usuario = DB::transaction(function () use (
            $validated,
            $nombres,
            $apellidos,
            $baseEmail
        ) {
            // Serializa la generacion de correos con la misma base en PostgreSQL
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

            $persona = Persona::create([
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'identificacion' => $validated['identificacion'],
                'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
            ]);

            return User::create([
                'persona_id' => $persona->id,
                'username' => $validated['username'],
                'email' => $email,
                'password' => $validated['password'],
                'estado' => true,
            ]);
        });

        return response()->json([
            'message' => 'Persona y usuario registrados correctamente.',
            'data' => [
                'persona' => [
                    'id' => $usuario->persona->id,
                    'nombres' => $usuario->persona->nombres,
                    'apellidos' => $usuario->persona->apellidos,
                    'identificacion' => $usuario->persona->identificacion,
                ],
                'usuario' => [
                    'id' => $usuario->id,
                    'username' => $usuario->username,
                    'email' => $usuario->email,
                    'estado' => $usuario->estado,
                ],
            ],
        ], 201);
    }
}