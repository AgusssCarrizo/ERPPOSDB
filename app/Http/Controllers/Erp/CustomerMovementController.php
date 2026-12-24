<?php

namespace App\Http\Controllers\Erp;

use App\Enums\CustomerMovementType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Erp\CustomerMovementRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pagos, deudas y devoluciones en la cuenta corriente de un cliente.
 */
class CustomerMovementController extends Controller
{
    public function create(Request $request, Customer $customer): View
    {
        return view('erp.customers.movement', [
            'customer' => $customer,
            'balance' => $customer->balance,
            'type' => CustomerMovementType::tryFrom((string) $request->query('tipo')) ?? CustomerMovementType::Payment,
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function store(CustomerMovementRequest $request, Customer $customer): RedirectResponse
    {
        $movement = $customer->movements()->create($request->validated());

        return redirect()
            ->route('erp.customers.show', $customer)
            ->with('success', "{$movement->type->label()} de ".money($movement->amount).' en la cuenta corriente.');
    }
}
