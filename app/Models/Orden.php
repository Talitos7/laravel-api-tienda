<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'fecha', 'estado', 'total'])]
class Orden extends Model
{
    use SoftDeletes;

    public const PENDIENTE = 'PENDIENTE';

    public const PAGADA = 'PAGADA';

    public const ENVIADA = 'ENVIADA';

    public const CANCELADA = 'CANCELADA';

    /**
     * Estados validos de una orden.
     *
     * @var list<string>
     */
    public const ESTADOS = [self::PENDIENTE, self::PAGADA, self::ENVIADA, self::CANCELADA];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'total' => 'decimal:2',
        ];
    }

    /**
     * El usuario dueño de la orden.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Los renglones (detalle) de la orden.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleOrden::class, 'orden_id');
    }

    /**
     * Los productos de la orden, con los datos del detalle en ->pivot.
     */
    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'detalle_ordens', 'orden_id', 'producto_id')
            ->wherePivotNull('deleted_at')
            ->withPivot(['id', 'cantidad', 'precio_unitario', 'subtotal'])
            ->withTimestamps();
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }

    /**
     * Vuelve a calcular el total sumando los subtotales de sus detalles.
     */
    public function recalcularTotal(): void
    {
        $this->update(['total' => $this->detalles()->sum('subtotal')]);
    }
}
