<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class ActualizarProductoRequest extends ApiFormRequest
{
    /**
     * 'sometimes' = solo se valida (y se actualiza) si el campo viene en el JSON.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'descripcion' => ['sometimes', 'nullable', 'string'],
            'precio' => ['sometimes', 'required', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'activo' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'precio.min' => 'El precio no puede ser negativo',
            'stock.min' => 'El stock no puede ser negativo',
        ];
    }
}
