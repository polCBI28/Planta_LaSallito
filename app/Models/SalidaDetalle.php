<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('salida_detalle')]
#[Fillable(['salida_id', 'stock_id', 'cantidad'])]
class SalidaDetalle extends Model
{
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
        ];
    }

    /**
     * Varios a 1.
     *
     * @return BelongsTo<Salida, $this>
     */
    public function salida(): BelongsTo
    {
        return $this->belongsTo(Salida::class);
    }

    /**
     * Varios a 1.
     *
     * @return BelongsTo<Stock, $this>
     */
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
