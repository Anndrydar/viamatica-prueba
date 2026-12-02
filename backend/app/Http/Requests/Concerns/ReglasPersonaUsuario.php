<?php

namespace App\Http\Requests\Concerns;

/**
 * Reglas de negocio compartidas para persona y usuario.
 * Se centralizan aqui para no repetirlas en registro, creacion y edicion.
 */
trait ReglasPersonaUsuario
{
    // 10 digitos y sin cuatro digitos iguales consecutivos.
    public const REGEX_IDENTIFICACION = '/^(?!.*(\d)\1{3})\d{10}$/';

    // 8 a 20 alfanumericos, al menos una mayuscula y un numero.
    public const REGEX_USERNAME = '/^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]{8,20}$/';

    // Minimo 8, una mayuscula, un signo y sin espacios.
    public const REGEX_PASSWORD = '/^(?=.*[A-Z])(?=.*[^A-Za-z0-9\s])\S{8,}$/';

    protected function reglaNombres(): array
    {
        return ['string', 'max:150', "regex:/^[\pL\s'-]+$/u"];
    }

    protected function reglaIdentificacion(): array
    {
        return ['string', 'regex:' . self::REGEX_IDENTIFICACION];
    }

    protected function reglaUsername(): array
    {
        return ['string', 'min:8', 'max:20', 'regex:' . self::REGEX_USERNAME];
    }

    protected function reglaPassword(): array
    {
        return ['string', 'min:8', 'max:100', 'regex:' . self::REGEX_PASSWORD];
    }

    protected function mensajesNegocio(): array
    {
        return [
            'nombres.regex' => 'Los nombres solo pueden contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo pueden contener letras y espacios.',
            'identificacion.regex' => 'La identificación debe tener 10 dígitos y no puede contener cuatro dígitos iguales consecutivos.',
            'identificacion.unique' => 'La identificación ya está registrada.',
            'username.regex' => 'El username debe tener entre 8 y 20 caracteres alfanuméricos, al menos una mayúscula y un número.',
            'username.unique' => 'El username ya está en uso.',
            'password.regex' => 'La contraseña debe tener al menos una mayúscula, un signo y no contener espacios.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $limpios = [];

        foreach (['nombres', 'apellidos', 'identificacion', 'username'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpios[$campo] = preg_replace('/\s+/', ' ', trim($this->input($campo)));
            }
        }

        $this->merge($limpios);
    }
}
