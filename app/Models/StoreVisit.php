<?php

namespace App\Models;

use App\Enums\VisitSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una visita a la tienda online. La registra App\Services\VisitTracker.
 */
#[Fillable(['date', 'source', 'pages', 'added_to_cart', 'asked_on_whatsapp', 'order_id'])]
class StoreVisit extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'source' => VisitSource::class,
            'pages' => 'integer',
            'added_to_cart' => 'boolean',
            'asked_on_whatsapp' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
