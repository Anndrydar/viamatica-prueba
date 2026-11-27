<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglasPersonaUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
{
    use ReglasPersonaUsuario;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('usuario'));
    }

    public function rules(): array
    {
        $usuario = $this->route('usuario');

        // Campos que un usuario comun no puede modificar de su propia cuenta.
        $soloAdmin = Rule::prohibitedIf(!$this->user()->esAdministrador());

        return [
            'nombres' => ['sometimes', 'required', ...$this->reglaNombres()],
            'apellidos' => ['sometimes', 'required', ...$this->reglaNombres()],
            'fecha_nacimiento' => ['sometimes', 'nullable', 'date', 'before:today', 'after:1900-01-01'],
            'username' => [
                'sometimes', 'required', ...$this->reglaUsername(),
                Rule::unique('usuarios', 'username')->ignore($usuario->id),
            ],
            'identificacion' => [
                $soloAdmin, 'sometimes', 'required', ...$this->reglaIdentificacion(),
                Rule::unique('personas', 'identificacion')->ignore($usuario->persona_id),
            ],
            'password' => [$soloAdmin, 'sometimes', 'required', ...$this->reglaPassword()],
            'estado' => [$soloAdmin, 'sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesNegocio() + [
            'identificacion.prohibited' => 'No tiene permitido modificar la identificación.',
            'password.prohibited' => 'Use la opción de recuperación para cambiar su contraseña.',
            'estado.prohibited' => 'No tiene permitido modificar el estado de la cuenta.',
        ];
    }
}
