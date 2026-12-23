<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('unidades')]
#[Fillable(['nombre', 'abreviatura'])]
class Unidad extends Model
{
    use HasFactory;

    /**
     * 1 a varios: una unidad la usan muchos productos.
     *
     * @return HasMany<Inventario, $this>
     */
    public function productos(): HasMany
    {
        return $this->hasMany(Inventario::class);
    }
}
