<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\ImportacionUsuariosService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Spec 003: valida solo la ESTRUCTURA del lote. Los valores de cada fila se
 * validan uno por uno en el servicio, para reportar los errores por fila en
 * lugar de rechazar todo el lote con un 422.
 */
class ImportarUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('importar', User::class) ?? false;
    }

    public function rules(): array
    {
        $max = ImportacionUsuariosService::MAX_FILAS_POR_LOTE;

        return [
            'filas' => ['required', 'array', 'min:1', "max:{$max}"],
            'filas.*' => ['required', 'array'],
            'filas.*.fila' => ['required', 'integer', 'min:1'],
            'filas.*.nombres' => ['nullable', 'string', 'max:255'],
            'filas.*.apellidos' => ['nullable', 'string', 'max:255'],
            'filas.*.identificacion' => ['nullable', 'string', 'max:50'],
            'filas.*.fecha_nacimiento' => ['nullable', 'string', 'max:20'],
            'filas.*.username' => ['nullable', 'string', 'max:255'],
            'filas.*.password' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        $max = ImportacionUsuariosService::MAX_FILAS_POR_LOTE;

        return [
            'filas.required' => 'No se recibieron filas para procesar.',
            'filas.max' => "Cada lote admite como máximo {$max} filas.",
        ];
    }
}
