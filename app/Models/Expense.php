<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Gasto del negocio. Se puede corregir o borrar: no mueve stock ni deudas.
 */
#[Fillable(['date', 'category', 'description', 'amount', 'method'])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'category' => ExpenseCategory::class,
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
        ];
    }

    #[Scope]
    protected function between(Builder $query, string $from, string $to): void
    {
        $query->whereDate('date', '>=', $from)->whereDate('date', '<=', $to);
    }
}
