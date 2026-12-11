<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\CrearUsuarioRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    use ApiResponse;

    /**
     * GET /usuarios?limit=10
     */
    public function listar(Request $req): JsonResponse
    {
        $limit = $req->integer('limit', 10);

        $usuarios = User::query()->paginate($limit);

        return $this->successResponse($usuarios);
    }

    /**
     * GET /usuarios/{id}
     */
    public function mostrar(Request $req): JsonResponse
    {
        $idUsuario = $req->route('id');

        $usuario = User::findOrFail($idUsuario);

        return $this->successResponse($usuario, 'Recuperado correctamente');
    }

    /**
     * POST /usuarios
     * La contraseña se encripta sola por el cast 'hashed' del modelo User.
     */
    public function crear(CrearUsuarioRequest $req): JsonResponse
    {
        $usuario = User::create($req->validated());

        return $this->successResponse($usuario, 'Usuario registrado correctamente', 201);
    }

    /**
     * PUT /usuarios/{id}
     */
    public function actualizar(ActualizarUsuarioRequest $req): JsonResponse
    {
        $idUsuario = $req->route('id');

        $usuario = User::findOrFail($idUsuario);
        $usuario->update($req->validated());

        return $this->successResponse($usuario, 'Usuario actualizado correctamente');
    }

    /**
     * DELETE /usuarios/{id}
     * No se puede eliminar un usuario que tenga ordenes.
     */
    public function eliminar(Request $req): JsonResponse
    {
        $idUsuario = $req->route('id');

        $usuario = User::findOrFail($idUsuario);

        if ($usuario->ordenes()->withTrashed()->exists()) {
            throw new ReglaNegocioException('No se puede eliminar un usuario que tiene ordenes');
        }

        $usuario->delete();

        return $this->successResponse(null, 'Eliminado correctamente');
    }

    /**
     * GET /usuarios/{id}/ordenes
     */
    public function listarOrdenes(Request $req): JsonResponse
    {
        $idUsuario = $req->route('id');

        $usuario = User::findOrFail($idUsuario);

        $ordenes = $usuario->ordenes()
            ->with('productos')
            ->latest('fecha')
            ->get();

        return $this->successResponse($ordenes);
    }
}
