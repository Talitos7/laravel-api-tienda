<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class CambiarEstadoProductoRequest extends ApiFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'activo' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activo.required' => 'El campo activo es obligatorio',
            'activo.boolean' => 'El campo activo debe ser true o false',
        ];
    }
}
