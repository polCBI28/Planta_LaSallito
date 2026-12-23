<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('inventario')]
#[Fillable(['codigo', 'descripcion', 'categoria_id', 'unidad_id'])]
class Inventario extends Model
{
    /**
     * Varios a 1: cada producto es de una categoría.
     *
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /**
     * Varios a 1: cada producto se mide en una unidad.
     *
     * @return BelongsTo<Unidad, $this>
     */
    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class);
    }

    /**
     * 1 a varios: un producto tiene varios lotes.
     *
     * @return HasMany<Stock, $this>
     */
    public function lotes(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * 1 a varios: un producto llega muchas veces.
     *
     * @return HasMany<Entrada, $this>
     */
    public function entradas(): HasMany
    {
        return $this->hasMany(Entrada::class);
    }
}
