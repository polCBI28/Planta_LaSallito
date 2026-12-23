<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('proveedores')]
#[Fillable(['nombre', 'telefono'])]
class Proveedor extends Model
{
    use HasFactory;

    /**
     * 1 a varios: un proveedor nos entrega muchas veces.
     *
     * @return HasMany<Entrada, $this>
     */
    public function entradas(): HasMany
    {
        return $this->hasMany(Entrada::class);
    }
}
