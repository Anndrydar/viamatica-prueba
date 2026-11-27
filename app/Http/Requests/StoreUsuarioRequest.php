<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglasPersonaUsuario;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreUsuarioRequest extends FormRequest
{
    use ReglasPersonaUsuario;

    public function authorize(): bool
    {
        // Registro publico: no hay usuario autenticado.
        if ($this->routeIs('registro')) {
            return true;
        }

        return $this->user()?->can('create', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', ...$this->reglaNombres()],
            'apellidos' => ['required', ...$this->reglaNombres()],
            'identificacion' => ['required', ...$this->reglaIdentificacion(), 'unique:personas,identificacion'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'username' => ['required', ...$this->reglaUsername(), 'unique:usuarios,username'],
            'password' => ['required', ...$this->reglaPassword()],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesNegocio();
    }
}
