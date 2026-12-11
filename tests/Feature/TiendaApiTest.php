<?php

use App\Models\Orden;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function crearProducto(array $datos = []): Producto
{
    return Producto::create(array_merge([
        'nombre' => 'Coca 2L',
        'precio' => 12.50,
        'stock' => 10,
    ], $datos));
}

function crearOrden(array $datos = []): Orden
{
    return Orden::create(array_merge([
        'user_id' => User::factory()->create()->id,
        'fecha' => '2026-12-10',
    ], $datos))->refresh();
}

test('crea un usuario con la contraseña encriptada y sin exponerla', function () {
    $response = $this->postJson('/api/usuarios', [
        'name' => 'Ana',
        'email' => 'ana@test.com',
        'password' => '12345678',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.email', 'ana@test.com')
        ->assertJsonMissingPath('data.password');

    expect(User::first()->password)->not->toBe('12345678');
});

test('valida el email repetido con el formato de ApiResponse', function () {
    User::factory()->create(['email' => 'ana@test.com']);

    $this->postJson('/api/usuarios', [
        'name' => 'Ana',
        'email' => 'ana@test.com',
        'password' => '12345678',
    ])->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Error de validacion')
        ->assertJsonPath('errors.email.0', 'El email ya esta registrado');
});

test('un usuario puede actualizar su propio email sin chocar con el unique', function () {
    $usuario = User::factory()->create(['email' => 'ana@test.com']);

    $this->putJson("/api/usuarios/{$usuario->id}", ['email' => 'ana@test.com', 'name' => 'Ana María'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Ana María');
});

test('responde 404 con formato ApiResponse cuando no existe', function () {
    $this->getJson('/api/productos/999')
        ->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Recurso no encontrado');
});

test('lista productos con busqueda y paginacion', function () {
    crearProducto(['nombre' => 'Coca 2L']);
    crearProducto(['nombre' => 'Pepsi 2L']);

    $this->getJson('/api/productos?buscar=coca')
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.nombre', 'Coca 2L');
});

test('actualizar producto no permite cambiar columnas fuera de las validadas', function () {
    $producto = crearProducto();

    $this->putJson("/api/productos/{$producto->id}", ['precio' => 15, 'id' => 500])
        ->assertOk()
        ->assertJsonPath('data.id', $producto->id)
        ->assertJsonPath('data.precio', '15.00');
});

test('agrega productos a la orden usando el precio de la BD, descuenta stock y calcula el total', function () {
    $coca = crearProducto(['precio' => 12.50, 'stock' => 10]);
    $pan = crearProducto(['nombre' => 'Pan', 'precio' => 2, 'stock' => 5]);
    $orden = crearOrden();

    $this->postJson("/api/ordenes/{$orden->id}/productos", [
        'productos' => [
            ['producto_id' => $coca->id, 'cantidad' => 3, 'precio_unitario' => 0],
            ['producto_id' => $pan->id, 'cantidad' => 1],
        ],
    ])->assertCreated()
        ->assertJsonPath('data.total', '39.50')
        ->assertJsonCount(2, 'data.productos');

    expect($coca->fresh()->stock)->toBe(7)
        ->and($pan->fresh()->stock)->toBe(4);
});

test('agregar el mismo producto dos veces suma la cantidad en el mismo renglon', function () {
    $coca = crearProducto(['precio' => 10, 'stock' => 10]);
    $orden = crearOrden();

    $this->postJson("/api/ordenes/{$orden->id}/productos", ['productos' => [['producto_id' => $coca->id, 'cantidad' => 2]]]);
    $this->postJson("/api/ordenes/{$orden->id}/productos", ['productos' => [['producto_id' => $coca->id, 'cantidad' => 3]]])
        ->assertCreated()
        ->assertJsonPath('data.total', '50.00')
        ->assertJsonPath('data.productos.0.pivot.cantidad', 5);

    expect($orden->detalles()->count())->toBe(1);
});

test('si un producto no tiene stock no se guarda ninguno (transaccion)', function () {
    $coca = crearProducto(['stock' => 10]);
    $pan = crearProducto(['nombre' => 'Pan', 'stock' => 1]);
    $orden = crearOrden();

    $this->postJson("/api/ordenes/{$orden->id}/productos", [
        'productos' => [
            ['producto_id' => $coca->id, 'cantidad' => 2],
            ['producto_id' => $pan->id, 'cantidad' => 5],
        ],
    ])->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Stock insuficiente para Pan. Disponible: 1');

    expect($coca->fresh()->stock)->toBe(10)
        ->and($orden->detalles()->count())->toBe(0);
});

test('no se puede agregar un producto inactivo', function () {
    $producto = crearProducto(['activo' => false]);
    $orden = crearOrden();

    $this->postJson("/api/ordenes/{$orden->id}/productos", [
        'productos' => [['producto_id' => $producto->id, 'cantidad' => 1]],
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'El producto Coca 2L no esta activo');
});

test('no se pueden agregar productos a una orden que no esta pendiente', function () {
    $producto = crearProducto();
    $orden = crearOrden(['estado' => Orden::PAGADA]);

    $this->postJson("/api/ordenes/{$orden->id}/productos", [
        'productos' => [['producto_id' => $producto->id, 'cantidad' => 1]],
    ])->assertUnprocessable();
});

test('quitar un producto devuelve el stock y recalcula el total', function () {
    $coca = crearProducto(['precio' => 10, 'stock' => 10]);
    $orden = crearOrden();
    $this->postJson("/api/ordenes/{$orden->id}/productos", ['productos' => [['producto_id' => $coca->id, 'cantidad' => 4]]]);

    $this->deleteJson("/api/ordenes/{$orden->id}/productos/{$coca->id}")
        ->assertOk()
        ->assertJsonPath('data.total', '0.00')
        ->assertJsonCount(0, 'data.productos');

    expect($coca->fresh()->stock)->toBe(10);
});

test('cancelar una orden devuelve el stock y ya no puede cambiar de estado', function () {
    $coca = crearProducto(['stock' => 10]);
    $orden = crearOrden();
    $this->postJson("/api/ordenes/{$orden->id}/productos", ['productos' => [['producto_id' => $coca->id, 'cantidad' => 4]]]);

    $this->patchJson("/api/ordenes/{$orden->id}/estado", ['estado' => 'CANCELADA'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'CANCELADA');

    expect($coca->fresh()->stock)->toBe(10);

    $this->patchJson("/api/ordenes/{$orden->id}/estado", ['estado' => 'PAGADA'])
        ->assertUnprocessable();
});

test('rechaza un estado de orden invalido', function () {
    $orden = crearOrden();

    $this->patchJson("/api/ordenes/{$orden->id}/estado", ['estado' => 'PERDIDA'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.estado.0', 'Estado no valido. Usa: PENDIENTE, PAGADA, ENVIADA, CANCELADA');
});

test('no se puede eliminar un usuario que tiene ordenes', function () {
    $orden = crearOrden();

    $this->deleteJson("/api/usuarios/{$orden->user_id}")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'No se puede eliminar un usuario que tiene ordenes');

    $this->getJson("/api/usuarios/{$orden->user_id}/ordenes")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});
