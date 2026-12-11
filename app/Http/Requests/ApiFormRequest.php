<?php

namespace App\Http\Requests;

use App\Traits\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Clase base de todas las validaciones de la API.
 * Si la validacion falla, responde un JSON 422 con el formato de ApiResponse.
 */
abstract class ApiFormRequest extends FormRequest
{
    use ApiResponse;

    /**
     * Cualquiera puede hacer la peticion (todavia no hay login).
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            $this->errorResponse('Error de validacion', 422, $validator->errors()->toArray())
        );
    }
}
