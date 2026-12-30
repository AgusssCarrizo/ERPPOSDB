<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una visita que consultó por un producto con el botón de WhatsApp de su ficha. La registra App\Services\VisitTracker.
 */
#[Fillable(['date', 'store_visit_id', 'product_id'])]
class ProductInquiry extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
