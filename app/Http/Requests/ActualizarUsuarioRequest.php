<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ActualizarUsuarioRequest extends ApiFormRequest
{
    /**
     * 'sometimes' = solo se valida (y se actualiza) si el campo viene en el JSON.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                // unico, pero ignorando al propio usuario que se esta editando
                Rule::unique('users', 'email')->ignore($this->route('id')),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.email' => 'El email no es valido',
            'email.unique' => 'El email ya esta registrado',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres',
        ];
    }
}
