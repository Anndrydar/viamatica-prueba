<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarUsuariosRequest extends FormRequest
{
    // Lista blanca de columnas ordenables (evita inyeccion en ORDER BY).
    public const ORDENABLES = ['id', 'username', 'email', 'created_at', 'last_login_at'];

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
    }

    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo', 'bloqueado', 'pendiente'])],
            'rol' => ['nullable', 'string', 'max:50'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'ordenar_por' => ['sometimes', 'string', Rule::in(self::ORDENABLES)],
            'direccion' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
        ];
    }
}
