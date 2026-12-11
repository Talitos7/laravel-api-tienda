<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class CrearOrdenRequest extends ApiFormRequest
{
    /**
     * El estado y el total NO se reciben: la orden siempre nace PENDIENTE y con total 0.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'fecha' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'El usuario es obligatorio',
            'user_id.exists' => 'El usuario no existe',
            'fecha.required' => 'La fecha es obligatoria',
            'fecha.date' => 'La fecha no es valida',
        ];
    }
}
