<?php

namespace App\Services;

use App\Models\User;
use App\Models\Persona;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Services\GeneradorCorreoService;

class UsuarioService
{
   
public function listar(array $filtros)
{
    $ordenarPor = $filtros['ordenar_por'] ?? 'id';
    $direccion = $filtros['direccion'] ?? 'desc';
    $porPagina = $filtros['per_page'] ?? 10;

    return User::with(['persona', 'roles'])
        ->when(!empty($filtros['buscar']), function ($query) use ($filtros) {
            $buscar = $filtros['buscar'];

            $query->where(function ($q) use ($buscar) {
                $q->where('username', 'ILIKE', "%{$buscar}%")
                    ->orWhere('email', 'ILIKE', "%{$buscar}%")
                    ->orWhereHas('persona', function ($persona) use ($buscar) {
                        $persona->where('nombres', 'ILIKE', "%{$buscar}%")
                            ->orWhere('apellidos', 'ILIKE', "%{$buscar}%")
                            ->orWhere('identificacion', 'ILIKE', "%{$buscar}%");
                    });
            });
        })
        ->orderBy($ordenarPor, $direccion)
        ->orderBy('id', 'desc')
        ->paginate($porPagina);
}


    public function consultar(User $usuario): User
    {
        return $usuario->load(['persona', 'roles']);
    }

    public function crear(
    array $datos,
    GeneradorCorreoService $generadorCorreo
): User {
    return DB::transaction(function () use ($datos, $generadorCorreo) {

        $email = $generadorCorreo->generar(
            $datos['nombres'],
            $datos['apellidos']
        );

        $persona = Persona::create([
            'nombres' => $datos['nombres'],
            'apellidos' => $datos['apellidos'],
            'identificacion' => $datos['identificacion'],
            'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
        ]);

        $usuario = User::create([
            'persona_id' => $persona->id,
            'username' => $datos['username'],
            'email' => $email,
            'password' => $datos['password'],
            'estado' => true,
        ]);

        return $usuario->load(['persona', 'roles']);
    });
}

    public function actualizar(User $usuario, array $datos): User
    {
        return DB::transaction(function () use ($usuario, $datos) {

            $datosPersona = array_intersect_key($datos, array_flip([
                'nombres',
                'apellidos',
                'identificacion',
                'fecha_nacimiento',
            ]));

            if (!empty($datosPersona)) {
                $usuario->persona()->update($datosPersona);
            }

            $datosUsuario = array_intersect_key($datos, array_flip([
                'username',
                'password',
                'estado',
            ]));

            $usuario->fill($datosUsuario);
            $usuario->save();

            return $usuario->fresh()->load(['persona', 'roles']);
        });
    }

    public function eliminar(User $usuario): void
    {
        DB::transaction(function () use ($usuario) {

            $usuario->tokens()->delete();

            DB::table('sesiones')
                ->where('usuario_id', $usuario->id)
                ->whereNull('cerrada_at')
                ->update([
                    'cerrada_at' => now(),
                    'motivo_cierre' => 'Cuenta eliminada',
                    'updated_at' => now(),
                ]);

            $usuario->persona()->delete();
            $usuario->delete();
        });
    }

    private function generarCorreo(string $nombres, string $apellidos): string
    {
        $primerNombre = explode(' ', trim($nombres))[0];
        $apellidosArray = explode(' ', trim($apellidos));

        $inicialNombre = mb_substr($primerNombre, 0, 1);
        $primerApellido = $apellidosArray[0];
        $inicialSegundoApellido = isset($apellidosArray[1])
            ? mb_substr($apellidosArray[1], 0, 1)
            : '';

        $base = \Illuminate\Support\Str::ascii(
            $inicialNombre . $primerApellido . $inicialSegundoApellido
        );

        $base = strtolower($base);
        DB::select(
            'SELECT pg_advisory_xact_lock(hashtext(?))',
            [$base]
        );

        $email = $base . '@mail.com';
        $contador = 1;

        while (User::where('email', $email)->exists()) {
            $email = $base . $contador . '@mail.com';
            $contador++;
        }

        return $email;
    }
}

