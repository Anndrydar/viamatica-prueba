<?php

namespace App\Services;

use App\Models\Persona;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsuarioService
{
    public function __construct(
        private GeneradorCorreoService $generadorCorreo,
        private AuditoriaService $auditoria,
    ) {}

    public function listar(array $filtros): LengthAwarePaginator
    {
        $ordenarPor = $filtros['ordenar_por'] ?? 'id';
        $direccion = $filtros['direccion'] ?? 'desc';
        $porPagina = $filtros['per_page'] ?? 10;

        // with() evita N+1 al serializar persona y roles.
        return User::query()
            ->with(['persona', 'roles'])
            ->when(!empty($filtros['buscar']), function ($query) use ($filtros) {
                $buscar = '%' . $filtros['buscar'] . '%';

                $query->where(function ($q) use ($buscar) {
                    $q->where('username', 'ILIKE', $buscar)
                        ->orWhere('email', 'ILIKE', $buscar)
                        ->orWhereHas('persona', function ($persona) use ($buscar) {
                            $persona->where('nombres', 'ILIKE', $buscar)
                                ->orWhere('apellidos', 'ILIKE', $buscar)
                                ->orWhere('identificacion', 'ILIKE', $buscar);
                        });
                });
            })
            ->when(($filtros['estado'] ?? null) === 'activo', fn ($q) => $q->where('estado', true)->whereNull('bloqueado_at')->where('activacion_pendiente', false))
            ->when(($filtros['estado'] ?? null) === 'pendiente', fn ($q) => $q->where('activacion_pendiente', true))
            ->when(($filtros['estado'] ?? null) === 'inactivo', fn ($q) => $q->where('estado', false))
            ->when(($filtros['estado'] ?? null) === 'bloqueado', fn ($q) => $q->whereNotNull('bloqueado_at'))
            ->when(!empty($filtros['rol']), fn ($q) => $q->whereHas(
                'roles',
                fn ($r) => $r->where('nombre', $filtros['rol'])
            ))
            ->orderBy($ordenarPor, $direccion)
            ->orderBy('id', 'desc')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function consultar(User $usuario): User
    {
        return $usuario->load(['persona', 'roles']);
    }

    /**
     * Crea persona + usuario en una sola transaccion y asigna el rol Usuario.
     * El correo se genera dentro de la misma transaccion con un advisory lock,
     * por lo que dos solicitudes concurrentes no obtienen el mismo correo.
     */
    /**
     * Con $pendienteActivacion (carga masiva, spec 007) la cuenta se crea con
     * una contraseña aleatoria que nadie conoce: el titular define la suya
     * desde el enlace de activación.
     */
    public function crear(array $datos, ?User $actor = null, bool $pendienteActivacion = false): User
    {
        return DB::transaction(function () use ($datos, $actor, $pendienteActivacion) {
            $email = $this->generadorCorreo->generar($datos['nombres'], $datos['apellidos']);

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
                'password' => $pendienteActivacion ? Str::random(48) : $datos['password'],
                'estado' => true,
                'activacion_pendiente' => $pendienteActivacion,
            ]);

            $rol = Role::firstOrCreate(
                ['nombre' => Role::USUARIO],
                ['descripcion' => 'Usuario comun']
            );
            $usuario->roles()->attach($rol->id);

            $this->auditoria->registrar(
                $actor ? 'USUARIO_CREADO' : 'USUARIO_REGISTRADO',
                'EXITOSO',
                match (true) {
                    $pendienteActivacion => 'Usuario importado; pendiente de activación por su titular.',
                    (bool) $actor => 'Usuario creado por un administrador.',
                    default => 'Registro publico de usuario.',
                },
                $actor?->id,
                $usuario->id,
            );

            return $usuario->load(['persona', 'roles']);
        });
    }

    public function actualizar(User $usuario, array $datos, User $actor): User
    {
        return DB::transaction(function () use ($usuario, $datos, $actor) {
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
            $cambioEstado = $usuario->isDirty('estado');
            $cambioPassword = $usuario->isDirty('password');
            $usuario->save();

            // Si se desactiva la cuenta o cambia la contraseña, se revocan sus sesiones.
            if ($cambioPassword || ($cambioEstado && !$usuario->estado)) {
                $this->revocarSesiones($usuario, $cambioPassword ? 'CAMBIO_PASSWORD' : 'CUENTA_DESACTIVADA');
            }

            $this->auditoria->registrar(
                'USUARIO_ACTUALIZADO',
                'EXITOSO',
                $this->auditoria->describirCambios(array_keys($datos)),
                $actor->id,
                $usuario->id,
            );

            if ($cambioEstado) {
                $this->auditoria->registrar(
                    $usuario->estado ? 'CUENTA_ACTIVADA' : 'CUENTA_DESACTIVADA',
                    'EXITOSO',
                    'Cambio de estado de la cuenta.',
                    $actor->id,
                    $usuario->id,
                );
            }

            return $usuario->fresh()->load(['persona', 'roles']);
        });
    }

    /**
     * Eliminacion logica de usuario y persona.
     */
    public function eliminar(User $usuario, User $actor): void
    {
        DB::transaction(function () use ($usuario, $actor) {
            $this->revocarSesiones($usuario, 'CUENTA_ELIMINADA');

            $usuario->persona()->delete();
            $usuario->delete();

            $this->auditoria->registrar(
                'USUARIO_ELIMINADO',
                'EXITOSO',
                'Eliminacion logica de usuario y persona.',
                $actor->id,
                $usuario->id,
            );
        });
    }

    public function desbloquear(User $usuario, User $actor): bool
    {
        return DB::transaction(function () use ($usuario, $actor) {
            $usuario = User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();

            if ($usuario->bloqueado_at === null) {
                return false;
            }

            $usuario->intentos_fallidos = 0;
            $usuario->bloqueado_at = null;
            $usuario->save();

            $this->auditoria->registrar(
                'DESBLOQUEO_CUENTA',
                'EXITOSO',
                'Cuenta desbloqueada por un administrador.',
                $actor->id,
                $usuario->id,
            );

            return true;
        });
    }

    private function revocarSesiones(User $usuario, string $motivo): void
    {
        DB::table('sesiones')
            ->where('usuario_id', $usuario->id)
            ->whereNull('cerrada_at')
            ->update([
                'cerrada_at' => now(),
                'motivo_cierre' => $motivo,
                'updated_at' => now(),
            ]);

        $usuario->tokens()->delete();
    }
}
