<?php

namespace App\Http\Controllers\Erp;

use App\Enums\BackorderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Erp\BackorderRequest;
use App\Models\Backorder;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Backordering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BackorderController extends Controller
{
    /**
     * Encargos por estado (pestañas). Sin filtro, los pendientes; "listos" = pendientes que ya tienen stock.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('estado');
        $status = BackorderStatus::tryFrom((string) $tab) ?? BackorderStatus::Waiting;
        $onlyReady = $tab === 'listos';

        return view('erp.backorders.index', [
            'backorders' => Backorder::query()
                ->with(['customer', 'product', 'sale'])
                ->withSum('deposits as deposit', 'amount')
                ->when($onlyReady, fn ($query) => $query->ready(), fn ($query) => $query->where('status', $status))
                // Pendientes: primero el que espera hace más. Cerrados: primero el último.
                ->when($status === BackorderStatus::Waiting, fn ($query) => $query->oldest()->oldest('id'), fn ($query) => $query->latest('closed_at')->latest('id'))
                ->paginate(25)
                ->withQueryString(),
            'tab' => $onlyReady ? 'listos' : $status->value,
            'counts' => [
                ...Backorder::query()->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status'),
                'listos' => Backorder::query()->ready()->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('erp.backorders.create', [
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'stock']),
            'customerId' => $request->integer('cliente') ?: null,
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function store(BackorderRequest $request, Backordering $backordering): RedirectResponse
    {
        $backorder = $backordering->place(
            $request->safe()->only(['customer_id', 'product_id', 'description', 'quantity', 'notes']),
            $request->deposit(),
        );

        return redirect()
            ->route('erp.customers.show', $backorder->customer_id)
            ->with('success', "Encargo de \"{$backorder->product_name}\" anotado.");
    }

    /**
     * Botones "Entregado" y "Cancelar" (vender por el POS también lo deja entregado).
     */
    public function update(Request $request, Backorder $backorder, Backordering $backordering): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(BackorderStatus::class)->except(BackorderStatus::Waiting)],
        ]);

        // Dos pestañas abiertas: el encargo puede haberse cerrado mientras tanto.
        if ($backorder->status !== BackorderStatus::Waiting) {
            return back()->with('error', 'Ese encargo ya estaba cerrado.');
        }

        if (BackorderStatus::from($validated['status']) === BackorderStatus::Delivered) {
            $backordering->deliver($backorder);

            return back()->with('success', 'Encargo marcado como entregado.');
        }

        $backordering->cancel($backorder);

        return back()->with('success', 'Encargo cancelado.'
            .($backorder->deposits()->exists() ? ' La seña sigue a favor del cliente: usala en otra venta o registrá la devolución.' : ''));
    }
}
