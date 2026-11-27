<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglasPersonaUsuario;
use Illuminate\Foundation\Http\FormRequest;

class RestablecerPasswordRequest extends FormRequest
{
    use ReglasPersonaUsuario;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', ...$this->reglaPassword(), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesNegocio();
    }
}
