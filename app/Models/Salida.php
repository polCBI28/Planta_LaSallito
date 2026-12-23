<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['fecha', 'entregado_por', 'recibido_por', 'observacion'])]
class Salida extends Model
{
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    /**
     * Varios a 1: quien entregó.
     *
     * @return BelongsTo<User, $this>
     */
    public function entregador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregado_por');
    }

    /**
     * Varios a 1: quien recibió en producción.
     *
     * @return BelongsTo<User, $this>
     */
    public function receptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recibido_por');
    }

    /**
     * 1 a varios: las líneas de la salida.
     *
     * @return HasMany<SalidaDetalle, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(SalidaDetalle::class);
    }

    /**
     * Varios a varios: los lotes que se entregaron.
     *
     * @return BelongsToMany<Stock, $this>
     */
    public function lotes(): BelongsToMany
    {
        return $this->belongsToMany(Stock::class, 'salida_detalle')->withPivot('cantidad');
    }
}
