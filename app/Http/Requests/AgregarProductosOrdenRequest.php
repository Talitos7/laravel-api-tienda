<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class AgregarProductosOrdenRequest extends ApiFormRequest
{
    /**
     * No se pide precio_unitario: el precio se toma del producto en la BD.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'integer', 'distinct', 'exists:productos,id'],
            'productos.*.cantidad' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'productos.required' => 'Debes enviar al menos un producto',
            'productos.*.producto_id.exists' => 'El producto no existe',
            'productos.*.producto_id.distinct' => 'El producto esta repetido en la lista',
            'productos.*.cantidad.min' => 'La cantidad debe ser al menos 1',
        ];
    }
}
