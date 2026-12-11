<?php

namespace App\Http\Requests;

use App\Models\Orden;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CambiarEstadoOrdenRequest extends ApiFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::in(Orden::ESTADOS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.required' => 'El estado es obligatorio',
            'estado.in' => 'Estado no valido. Usa: '.implode(', ', Orden::ESTADOS),
        ];
    }
}
