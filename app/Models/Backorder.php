<?php

namespace App\Models;

use App\Enums\BackorderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Encargo: un cliente espera un producto que no tenemos en stock. Cambia con App\Services\Backordering.
 */
#[Fillable(['customer_id', 'product_id', 'description', 'quantity', 'status', 'notes', 'sale_id', 'closed_at'])]
class Backorder extends Model
{
    protected $attributes = ['status' => 'waiting'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'status' => BackorderStatus::class,
            'closed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * La seña que dejó al encargarlo.
     */
    public function deposits(): HasMany
    {
        return $this->hasMany(CustomerMovement::class);
    }

    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', BackorderStatus::Waiting);
    }

    /**
     * Pendientes que ya se pueden entregar porque alcanza el stock.
     */
    #[Scope]
    protected function ready(Builder $query): void
    {
        $query->waiting()->whereHas('product', fn (Builder $query) => $query->whereColumn('products.stock', '>=', 'backorders.quantity'));
    }

    protected function isReady(): Attribute
    {
        return Attribute::get(fn () => $this->status === BackorderStatus::Waiting
            && $this->product !== null
            && $this->product->stock >= $this->quantity);
    }

    /**
     * Qué encargó: el producto cargado o lo que se escribió a mano.
     */
    protected function productName(): Attribute
    {
        return Attribute::get(fn () => $this->product?->name ?? $this->description);
    }

    /**
     * WhatsApp para avisarle que ya llegó (null si no tiene teléfono).
     */
    public function arrivedWhatsappUrl(): ?string
    {
        return whatsapp_url($this->customer->phone, "¡Hola {$this->customer->name}! Ya llegó lo que nos encargaste: {$this->quantity} × {$this->product_name}. ¿Cómo lo querés recibir?");
    }
}
