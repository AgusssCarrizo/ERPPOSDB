<?php

namespace App\Models;

use App\Enums\CustomerOrigin;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'origin', 'instagram', 'phone', 'email', 'document', 'address', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * Saldo de la cuenta corriente: lo que quedó a cuenta de sus ventas, más deudas y devoluciones, menos pagos.
     */
    private const BALANCE_SQL = <<<'SQL'
        (select coalesce(sum(sales.on_account), 0) from sales where sales.customer_id = customers.id)
        + (select coalesce(sum(case when customer_movements.type = 'payment' then -customer_movements.amount else customer_movements.amount end), 0)
           from customer_movements where customer_movements.customer_id = customers.id)
        SQL;

    protected function casts(): array
    {
        return ['origin' => CustomerOrigin::class];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CustomerMovement::class);
    }

    public function backorders(): HasMany
    {
        return $this->hasMany(Backorder::class);
    }

    /**
     * Trae el saldo en la misma consulta, para los listados.
     */
    #[Scope]
    protected function withBalance(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('customers.*');
        }

        $query->selectRaw('('.self::BALANCE_SQL.') as account_balance');
    }

    /**
     * Solo los que deben algo. (0,004 y no 0: SQLite suma con decimales flotantes.)
     */
    #[Scope]
    protected function owing(Builder $query): void
    {
        $query->whereRaw('('.self::BALANCE_SQL.') > 0.004');
    }

    /**
     * Lo que nos debe el cliente. Negativo = tiene saldo a favor (ej.: dejó una seña).
     */
    protected function balance(): Attribute
    {
        return Attribute::get(fn () => round((float) ($this->account_balance
            ?? static::query()->withBalance()->whereKey($this->getKey())->first()?->account_balance), 2));
    }

    /**
     * Datos para el buscador de clientes del POS.
     *
     * @return array{id: int, name: string, origin: string, detail: ?string, balance: float}
     */
    public function forPos(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'origin' => $this->origin->label(),
            'detail' => $this->instagram ? "@{$this->instagram}" : $this->phone,
            'balance' => $this->balance,
        ];
    }

    /**
     * Tiene ventas, movimientos o encargos: no se puede borrar sin perder la historia.
     */
    public function hasHistory(): bool
    {
        return $this->sales()->exists() || $this->movements()->exists() || $this->backorders()->exists();
    }
}
