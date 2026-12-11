<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nombre', 'descripcion', 'precio', 'stock', 'activo'])]
class Producto extends Model
{
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Las órdenes en las que aparece este producto (a través de detalle_ordens).
     */
    public function ordenes(): BelongsToMany
    {
        return $this->belongsToMany(Orden::class, 'detalle_ordens', 'producto_id', 'orden_id')
            ->wherePivotNull('deleted_at')
            ->withPivot(['id', 'cantidad', 'precio_unitario', 'subtotal'])
            ->withTimestamps();
    }

    /**
     * Los renglones de detalle donde aparece este producto.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleOrden::class, 'producto_id');
    }
}
