<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Color (o diseño) que se elige al vender y en la tienda. Su stock es una parte del stock del producto
 * y solo cambia a través de App\Services\Inventory.
 */
#[Fillable(['product_id', 'name', 'hex', 'position', 'stock'])]
class ProductColor extends Model
{
    protected function casts(): array
    {
        return ['stock' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('position')->orderBy('id');
    }
}
