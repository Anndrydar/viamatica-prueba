<?php

namespace App\Services;

use App\Http\Requests\StoreUsuarioRequest;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Carga masiva de usuarios (spec 003).
 *
 * El archivo se lee y se valida en el navegador; aqui llegan solo filas JSON,
 * en lotes de hasta 200. El servidor nunca confia en el cliente: valida cada
 * fila de nuevo con las mismas reglas del formulario.
 *
 * Estrategia de persistencia:
 * - Cada fila valida se guarda en su propia transaccion (UsuarioService::crear).
 *   Un error en una fila no revierte las demas.
 * - Idempotencia: si la identificacion o el username ya existen, la fila se
 *   reporta como DUPLICADO y no se vuelve a insertar. Reprocesar el mismo
 *   archivo no genera duplicados.
 * - Los existentes del lote se precargan en 2 consultas (no 2 por fila).
 * - Los indices unicos de la BD son la ultima garantia ante concurrencia.
 * - Las cuentas importadas siempre son de tipo "Usuario" (spec 002).
 * - Sin contrasenas (spec 007): cada cuenta queda pendiente de activacion y su
 *   titular recibe un enlace para crear la suya. El administrador nunca la conoce.
 */
class ImportacionUsuariosService
{
    public const COLUMNAS = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'username'];

    public const MAX_FILAS_POR_LOTE = 200;

    public function __construct(
        private UsuarioService $usuarioService,
        private AuditoriaService $auditoria,
        private ActivacionCuentaService $activacion,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $filas  cada una con "fila" (numero de linea) y las columnas
     */
    public function importarFilas(array $filas, User $actor): array
    {
        // Mismas reglas del formulario, salvo la contraseña: la define el titular.
        $request = new StoreUsuarioRequest();
        $reglas = array_diff_key($request->rules(), ['password' => true]);
        $mensajes = $request->messages();

        $filas = array_map(fn (array $fila) => $this->normalizar($fila), $filas);
        $existentes = $this->precargarExistentes($filas);

        $resultado = [];
        $vistos = ['identificacion' => [], 'username' => []];

        foreach ($filas as $datos) {
            $base = [
                'fila' => $datos['fila'],
                'identificacion' => $datos['identificacion'],
                'username' => $datos['username'],
            ];

            $duplicado = $this->buscarDuplicado($datos, $vistos, $existentes);
            $vistos['identificacion'][$datos['identificacion'] ?? ''] = true;
            $vistos['username'][mb_strtolower($datos['username'] ?? '')] = true;

            if ($duplicado) {
                $resultado[] = $base + ['estado' => 'DUPLICADO', 'mensajes' => [$duplicado]];
                continue;
            }

            $validador = Validator::make($datos, $reglas, $mensajes);

            if ($validador->fails()) {
                $resultado[] = $base + ['estado' => 'ERROR', 'mensajes' => $validador->errors()->all()];
                continue;
            }

            try {
                $usuario = $this->usuarioService->crear($validador->validated(), $actor, pendienteActivacion: true);
                $enviada = $this->activacion->enviar($usuario);
                $resultado[] = $base + [
                    'estado' => 'CREADO',
                    'email' => $usuario->email,
                    'activacion_enviada' => $enviada,
                    'mensajes' => $enviada ? [] : ['La cuenta se creó, pero no se pudo enviar el correo de activación. Reenvíalo desde Usuarios.'],
                ];
            } catch (UniqueConstraintViolationException) {
                // Carrera con otra carga simultanea: la verificacion previa no
                // vio el registro, pero el indice unico lo rechazo. No es un
                // error: el registro ya existe (idempotencia garantizada por la BD).
                $resultado[] = $base + [
                    'estado' => 'DUPLICADO',
                    'mensajes' => ['Otra carga simultánea ya registró esta identificación o username.'],
                ];
            } catch (Throwable $e) {
                report($e);
                $resultado[] = $base + ['estado' => 'ERROR', 'mensajes' => ['No se pudo guardar la fila.']];
            }
        }

        $resumen = [
            'total' => count($resultado),
            'creados' => count(array_filter($resultado, fn ($f) => $f['estado'] === 'CREADO')),
            'duplicados' => count(array_filter($resultado, fn ($f) => $f['estado'] === 'DUPLICADO')),
            'errores' => count(array_filter($resultado, fn ($f) => $f['estado'] === 'ERROR')),
        ];

        // Sin datos personales ni contraseñas: solo los totales.
        $this->auditoria->registrar(
            'IMPORTACION_USUARIOS',
            $resumen['errores'] > 0 ? 'PARCIAL' : 'EXITOSO',
            sprintf(
                'Lote procesado. Total: %d, creados: %d, duplicados: %d, errores: %d.',
                $resumen['total'], $resumen['creados'], $resumen['duplicados'], $resumen['errores']
            ),
            $actor->id,
        );

        return ['resumen' => $resumen, 'filas' => $resultado];
    }

    /**
     * Quita espacios sobrantes y deja solo las columnas conocidas.
     */
    private function normalizar(array $fila): array
    {
        $datos = ['fila' => (int) $fila['fila']];

        foreach (self::COLUMNAS as $columna) {
            $valor = $fila[$columna] ?? null;
            $valor = is_string($valor) ? preg_replace('/\s+/', ' ', trim($valor)) : null;
            $datos[$columna] = $valor === '' ? null : $valor;
        }

        return $datos;
    }

    /**
     * Identificaciones y usernames del lote que ya existen (incluidos los
     * eliminados logicamente): 2 consultas para todo el lote.
     */
    private function precargarExistentes(array $filas): array
    {
        $identificaciones = array_values(array_filter(array_column($filas, 'identificacion')));
        $usernames = array_values(array_filter(array_map(
            fn ($u) => $u ? mb_strtolower($u) : null,
            array_column($filas, 'username')
        )));

        return [
            'identificacion' => array_flip(
                Persona::withTrashed()->whereIn('identificacion', $identificaciones)->pluck('identificacion')->all()
            ),
            'username' => array_flip(
                User::withTrashed()
                    ->whereIn(DB::raw('LOWER(username)'), $usernames)
                    ->pluck('username')
                    ->map(fn ($u) => mb_strtolower($u))
                    ->all()
            ),
        ];
    }

    private function buscarDuplicado(array $datos, array $vistos, array $existentes): ?string
    {
        $identificacion = $datos['identificacion'] ?? '';
        $username = mb_strtolower($datos['username'] ?? '');

        if ($identificacion !== '' && isset($vistos['identificacion'][$identificacion])) {
            return 'Identificación repetida dentro del archivo.';
        }

        if ($username !== '' && isset($vistos['username'][$username])) {
            return 'Username repetido dentro del archivo.';
        }

        if ($identificacion !== '' && isset($existentes['identificacion'][$identificacion])) {
            return 'La identificación ya está registrada.';
        }

        if ($username !== '' && isset($existentes['username'][$username])) {
            return 'El username ya está en uso.';
        }

        return null;
    }
}
