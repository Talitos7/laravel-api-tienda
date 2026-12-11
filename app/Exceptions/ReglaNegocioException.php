<?php

namespace App\Exceptions;

use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Se lanza cuando se rompe una regla de la tienda (sin stock, producto inactivo, etc.).
 * Si se lanza dentro de DB::transaction, Laravel deshace todo lo que se hizo.
 */
class ReglaNegocioException extends Exception
{
    use ApiResponse;

    public function render(): JsonResponse
    {
        return $this->errorResponse($this->getMessage(), 422);
    }
}
