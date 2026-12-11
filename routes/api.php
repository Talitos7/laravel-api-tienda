<?php

use App\Http\Controllers\OrdenController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Usuarios
Route::get('/usuarios', [UsuarioController::class, 'listar']);
Route::get('/usuarios/{id}', [UsuarioController::class, 'mostrar']);
Route::post('/usuarios', [UsuarioController::class, 'crear']);
Route::put('/usuarios/{id}', [UsuarioController::class, 'actualizar']);
Route::delete('/usuarios/{id}', [UsuarioController::class, 'eliminar']);
Route::get('/usuarios/{id}/ordenes', [UsuarioController::class, 'listarOrdenes']);

// Productos
Route::get('/productos', [ProductoController::class, 'listar']);
Route::get('/productos/{id}', [ProductoController::class, 'mostrar']);
Route::post('/productos', [ProductoController::class, 'crear']);
Route::put('/productos/{id}', [ProductoController::class, 'actualizar']);
Route::patch('/productos/{id}/estado', [ProductoController::class, 'cambiarEstado']);
Route::delete('/productos/{id}', [ProductoController::class, 'eliminar']);

// Ordenes
Route::get('/ordenes', [OrdenController::class, 'listar']);
Route::get('/ordenes/{idOrden}', [OrdenController::class, 'mostrar']);
Route::post('/ordenes', [OrdenController::class, 'crear']);
Route::post('/ordenes/{idOrden}/productos', [OrdenController::class, 'agregarProductos']);
Route::delete('/ordenes/{idOrden}/productos/{idProducto}', [OrdenController::class, 'quitarProducto']);
Route::patch('/ordenes/{idOrden}/estado', [OrdenController::class, 'cambiarEstado']);
