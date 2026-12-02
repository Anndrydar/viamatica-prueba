<?php

namespace App\Services;

use App\Http\Requests\StoreUsuarioRequest;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Carga masiva de usuarios desde CSV.
 *
 * Estrategia de persistencia:
 * - Cada fila valida se guarda en su propia transaccion (UsuarioService::crear).
 *   Un error en una fila no revierte las demas.
 * - Idempotencia: si la identificacion o el username ya existen, la fila se
 *   reporta como DUPLICADO y no se vuelve a insertar. Reprocesar el mismo
 *   archivo no genera duplicados.
 * - Los duplicados dentro del mismo archivo tambien se detectan.
 * - Los indices unicos de la BD son la ultima garantia ante concurrencia.
 */
class ImportacionUsuariosService
{
    public const COLUMNAS = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'username', 'password'];

    public const MAX_FILAS = 1000;

    public function __construct(
        private UsuarioService $usuarioService,
        private AuditoriaService $auditoria,
    ) {}

    public function importar(UploadedFile $archivo, User $actor): array
    {
        $filas = $this->leerCsv($archivo);
        $request = new StoreUsuarioRequest();
        $reglas = $request->rules();
        $mensajes = $request->messages();

        $resultado = [];
        $vistos = ['identificacion' => [], 'username' => []];

        foreach ($filas as $numero => $datos) {
            $datos = array_map(fn ($v) => $v === null ? null : preg_replace('/\s+/', ' ', trim($v)), $datos);
            $datos['fecha_nacimiento'] = $datos['fecha_nacimiento'] ?: null;

            $base = [
                'fila' => $numero,
                'identificacion' => $datos['identificacion'] ?? null,
                'username' => $datos['username'] ?? null,
            ];

            // Duplicados (en BD o repetidos en el archivo) se omiten sin error.
            $duplicado = $this->buscarDuplicado($datos, $vistos);
            $vistos['identificacion'][] = $datos['identificacion'] ?? '';
            $vistos['username'][] = mb_strtolower($datos['username'] ?? '');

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
                $usuario = $this->usuarioService->crear($validador->validated(), $actor);
                $resultado[] = $base + ['estado' => 'CREADO', 'email' => $usuario->email, 'mensajes' => []];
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

        $this->auditoria->registrar(
            'IMPORTACION_USUARIOS',
            $resumen['errores'] > 0 ? 'PARCIAL' : 'EXITOSO',
            sprintf(
                'Archivo procesado. Total: %d, creados: %d, duplicados: %d, errores: %d.',
                $resumen['total'], $resumen['creados'], $resumen['duplicados'], $resumen['errores']
            ),
            $actor->id,
        );

        return ['resumen' => $resumen, 'filas' => $resultado];
    }

    private function buscarDuplicado(array $datos, array $vistos): ?string
    {
        $identificacion = $datos['identificacion'] ?? '';
        $username = $datos['username'] ?? '';

        if ($identificacion !== '' && in_array($identificacion, $vistos['identificacion'], true)) {
            return 'Identificación repetida dentro del archivo.';
        }

        if ($username !== '' && in_array(mb_strtolower($username), $vistos['username'], true)) {
            return 'Username repetido dentro del archivo.';
        }

        if ($identificacion !== '' && Persona::withTrashed()->where('identificacion', $identificacion)->exists()) {
            return 'La identificación ya está registrada.';
        }

        if ($username !== '' && User::withTrashed()->where('username', $username)->exists()) {
            return 'El username ya está en uso.';
        }

        return null;
    }

    /**
     * @return array<int, array<string, string|null>> filas indexadas por numero de linea
     */
    private function leerCsv(UploadedFile $archivo): array
    {
        $manejador = fopen($archivo->getRealPath(), 'r');

        $primeraLinea = fgets($manejador);
        $primeraLinea = preg_replace('/^\xEF\xBB\xBF/', '', (string) $primeraLinea);
        $delimitador = substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',') ? ';' : ',';

        $cabecera = array_map(
            fn ($c) => mb_strtolower(trim($c)),
            str_getcsv($primeraLinea, $delimitador, '"', '')
        );

        $faltantes = array_diff(['nombres', 'apellidos', 'identificacion', 'username', 'password'], $cabecera);

        if (!empty($faltantes)) {
            fclose($manejador);
            throw ValidationException::withMessages([
                'archivo' => 'Faltan columnas obligatorias: ' . implode(', ', $faltantes) . '.',
            ]);
        }

        $filas = [];
        $linea = 1;

        while (($valores = fgetcsv($manejador, 0, $delimitador, '"', '')) !== false) {
            $linea++;

            if ($valores === [null] || implode('', $valores) === '') {
                continue;
            }

            if (count($filas) >= self::MAX_FILAS) {
                fclose($manejador);
                throw ValidationException::withMessages([
                    'archivo' => 'El archivo supera el máximo de ' . self::MAX_FILAS . ' filas.',
                ]);
            }

            $fila = [];
            foreach (self::COLUMNAS as $columna) {
                $indice = array_search($columna, $cabecera, true);
                $fila[$columna] = $indice !== false ? ($valores[$indice] ?? null) : null;
            }

            $filas[$linea] = $fila;
        }

        fclose($manejador);

        if (empty($filas)) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo no contiene filas para procesar.',
            ]);
        }

        return $filas;
    }
}
