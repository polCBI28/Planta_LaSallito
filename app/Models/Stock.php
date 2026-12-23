<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('stock')]
#[Fillable(['inventario_id', 'lote', 'cantidad_actual', 'fecha_vencimiento'])]
class Stock extends Model
{
    protected function casts(): array
    {
        return [
            'cantidad_actual' => 'decimal:3',
            'fecha_vencimiento' => 'date',
        ];
    }

    /**
     * Varios a 1: el lote es de un producto.
     *
     * @return BelongsTo<Inventario, $this>
     */
    public function inventario(): BelongsTo
    {
        return $this->belongsTo(Inventario::class);
    }

    /**
     * 1 a 1: la recepción que creó este lote.
     *
     * @return HasOne<Entrada, $this>
     */
    public function entrada(): HasOne
    {
        return $this->hasOne(Entrada::class);
    }

    /**
     * 1 a varios: el kardex del lote.
     *
     * @return HasMany<Movimiento, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }

    /**
     * 1 a varios: hallazgos y defectos.
     *
     * @return HasMany<Observacion, $this>
     */
    public function observaciones(): HasMany
    {
        return $this->hasMany(Observacion::class);
    }

    /**
     * Varios a varios: salidas en las que se entregó este lote.
     *
     * @return BelongsToMany<Salida, $this>
     */
    public function salidas(): BelongsToMany
    {
        return $this->belongsToMany(Salida::class, 'salida_detalle')->withPivot('cantidad');
    }

    public function codigoCompleto(): string
    {
        return $this->inventario->codigo.'-'.$this->lote;
    }

    public function estaVencido(): bool
    {
        return $this->fecha_vencimiento !== null && $this->fecha_vencimiento->lt(today());
    }

    public function porVencer(): bool
    {
        return $this->fecha_vencimiento !== null
            && ! $this->estaVencido()
            && $this->fecha_vencimiento->lte(today()->addDays(30));
    }
}
