<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\AgregarProductosOrdenRequest;
use App\Http\Requests\CambiarEstadoOrdenRequest;
use App\Http\Requests\CrearOrdenRequest;
use App\Models\DetalleOrden;
use App\Models\Orden;
use App\Models\Producto;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrdenController extends Controller
{
    use ApiResponse;

    /**
     * GET /ordenes?estado=PENDIENTE&limit=10
     */
    public function listar(Request $req): JsonResponse
    {
        $limit = $req->integer('limit', 10);
        $estado = $req->query('estado');

        $ordenes = Orden::query()
            ->with('usuario')
            ->when($estado, fn ($query) => $query->where('estado', $estado))
            ->latest('fecha')
            ->paginate($limit);

        return $this->successResponse($ordenes);
    }

    /**
     * GET /ordenes/{idOrden}
     */
    public function mostrar(Request $req): JsonResponse
    {
        $idOrden = $req->route('idOrden');

        $orden = Orden::with(['usuario', 'productos'])->findOrFail($idOrden);

        return $this->successResponse($orden, 'Recuperado correctamente');
    }

    /**
     * POST /ordenes
     * La orden siempre nace PENDIENTE y con total 0 (valores por defecto de la migracion).
     */
    public function crear(CrearOrdenRequest $req): JsonResponse
    {
        $orden = Orden::create($req->validated());

        return $this->successResponse($orden->refresh(), 'Orden creada', 201);
    }

    /**
     * POST /ordenes/{idOrden}/productos
     * Body: { "productos": [ { "producto_id": 1, "cantidad": 3 } ] }
     */
    public function agregarProductos(AgregarProductosOrdenRequest $req): JsonResponse
    {
        $idOrden = $req->route('idOrden');
        $items = $req->validated('productos');

        $orden = DB::transaction(function () use ($idOrden, $items) {
            // lockForUpdate: bloquea la fila hasta terminar, para que dos peticiones
            // al mismo tiempo no vendan el mismo stock
            $orden = Orden::lockForUpdate()->findOrFail($idOrden);

            if (! $orden->estaPendiente()) {
                throw new ReglaNegocioException('Solo se pueden agregar productos a una orden PENDIENTE');
            }

            foreach ($items as $item) {
                $producto = Producto::lockForUpdate()->findOrFail($item['producto_id']);
                $cantidad = $item['cantidad'];

                if (! $producto->activo) {
                    throw new ReglaNegocioException("El producto {$producto->nombre} no esta activo");
                }

                if ($producto->stock < $cantidad) {
                    throw new ReglaNegocioException(
                        "Stock insuficiente para {$producto->nombre}. Disponible: {$producto->stock}"
                    );
                }

                // Si el producto ya estaba en la orden, se suma la cantidad al mismo renglon
                $detalle = DetalleOrden::firstOrNew([
                    'orden_id' => $orden->id,
                    'producto_id' => $producto->id,
                ]);

                $detalle->cantidad = ($detalle->cantidad ?? 0) + $cantidad;
                $detalle->precio_unitario = $producto->precio;
                $detalle->subtotal = $detalle->cantidad * $producto->precio;
                $detalle->save();

                $producto->decrement('stock', $cantidad);
            }

            $orden->recalcularTotal();

            return $orden;
        });

        return $this->successResponse($orden->load('productos'), 'Productos agregados', 201);
    }

    /**
     * DELETE /ordenes/{idOrden}/productos/{idProducto}
     * Quita el producto de la orden y devuelve su stock.
     */
    public function quitarProducto(Request $req): JsonResponse
    {
        $idOrden = $req->route('idOrden');
        $idProducto = $req->route('idProducto');

        $orden = DB::transaction(function () use ($idOrden, $idProducto) {
            $orden = Orden::lockForUpdate()->findOrFail($idOrden);

            if (! $orden->estaPendiente()) {
                throw new ReglaNegocioException('Solo se pueden quitar productos de una orden PENDIENTE');
            }

            $detalle = DetalleOrden::where('orden_id', $orden->id)
                ->where('producto_id', $idProducto)
                ->firstOrFail();

            Producto::withTrashed()
                ->whereKey($detalle->producto_id)
                ->increment('stock', $detalle->cantidad);

            $detalle->delete();

            $orden->recalcularTotal();

            return $orden;
        });

        return $this->successResponse($orden->load('productos'), 'Producto quitado de la orden');
    }

    /**
     * PATCH /ordenes/{idOrden}/estado
     * Body: { "estado": "PAGADA" }
     * Si se cancela, se devuelve el stock de todos sus productos.
     */
    public function cambiarEstado(CambiarEstadoOrdenRequest $req): JsonResponse
    {
        $idOrden = $req->route('idOrden');
        $nuevoEstado = $req->validated('estado');

        $orden = DB::transaction(function () use ($idOrden, $nuevoEstado) {
            $orden = Orden::lockForUpdate()->findOrFail($idOrden);

            if ($orden->estado === Orden::CANCELADA) {
                throw new ReglaNegocioException('Una orden CANCELADA ya no puede cambiar de estado');
            }

            if ($nuevoEstado === Orden::CANCELADA) {
                foreach ($orden->detalles as $detalle) {
                    Producto::withTrashed()
                        ->whereKey($detalle->producto_id)
                        ->increment('stock', $detalle->cantidad);
                }
            }

            $orden->update(['estado' => $nuevoEstado]);

            return $orden;
        });

        return $this->successResponse($orden, 'Estado actualizado');
    }
}
