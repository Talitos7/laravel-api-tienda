<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarProductoRequest;
use App\Http\Requests\CambiarEstadoProductoRequest;
use App\Http\Requests\CrearProductoRequest;
use App\Models\Producto;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    use ApiResponse;

    /**
     * GET /productos?buscar=coca&limit=10&page=1
     */
    public function listar(Request $req): JsonResponse
    {
        $limit = $req->integer('limit', 10);
        $buscar = $req->query('buscar');

        $productos = Producto::query()
            ->when($buscar, fn ($query) => $query->where('nombre', 'like', "%{$buscar}%"))
            ->orderBy('nombre')
            ->paginate($limit);

        return $this->successResponse($productos);
    }

    /**
     * GET /productos/{id}
     */
    public function mostrar(Request $req): JsonResponse
    {
        $idProducto = $req->route('id');

        $producto = Producto::findOrFail($idProducto);

        return $this->successResponse($producto, 'Recuperado correctamente');
    }

    /**
     * POST /productos
     */
    public function crear(CrearProductoRequest $req): JsonResponse
    {
        $producto = Producto::create($req->validated());

        return $this->successResponse($producto, 'Producto registrado correctamente', 201);
    }

    /**
     * PUT /productos/{id}
     */
    public function actualizar(ActualizarProductoRequest $req): JsonResponse
    {
        $idProducto = $req->route('id');

        $producto = Producto::findOrFail($idProducto);
        $producto->update($req->validated());

        return $this->successResponse($producto, 'Producto actualizado correctamente');
    }

    /**
     * PATCH /productos/{id}/estado
     */
    public function cambiarEstado(CambiarEstadoProductoRequest $req): JsonResponse
    {
        $idProducto = $req->route('id');

        $producto = Producto::findOrFail($idProducto);
        $producto->update(['activo' => $req->boolean('activo')]);

        return $this->successResponse($producto, 'Estado actualizado');
    }

    /**
     * DELETE /productos/{id}  (soft delete)
     */
    public function eliminar(Request $req): JsonResponse
    {
        $idProducto = $req->route('id');

        $producto = Producto::findOrFail($idProducto);
        $producto->delete();

        return $this->successResponse(null, 'Eliminado correctamente');
    }
}
