<?php

namespace App\Http\Controllers\Erp;

use App\Enums\BackorderStatus;
use App\Enums\CustomerMovementType;
use App\Enums\CustomerOrigin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Erp\CustomerRequest;
use App\Models\Backorder;
use App\Models\Customer;
use App\Models\CustomerMovement;
use App\Models\Sale;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Listado con filtros: búsqueda, origen (redes / local) y situación (con deuda / con encargos).
     */
    public function index(Request $request): View
    {
        $origin = CustomerOrigin::tryFrom((string) $request->query('origen'));
        $situation = in_array($request->query('ver'), ['deuda', 'encargos'], true) ? $request->query('ver') : null;
        $search = trim((string) $request->query('q'));

        $customers = Customer::query()
            ->withBalance()
            ->withMax('sales as last_sale_at', 'created_at')
            ->withCount([
                'backorders as waiting_count' => fn ($query) => $query->waiting(),
                'backorders as ready_count' => fn ($query) => $query->ready(),
            ])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('instagram', '%'.ltrim($search, '@').'%')
                ->orWhereLike('phone', "%{$search}%")
                ->orWhereLike('document', "%{$search}%")))
            ->when($origin, fn ($query) => $query->where('origin', $origin))
            ->when($situation === 'deuda', fn ($query) => $query->owing())
            ->when($situation === 'encargos', fn ($query) => $query->whereHas('backorders', fn ($query) => $query->waiting()))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $debtors = Customer::query()->withBalance()->owing()->get();

        return view('erp.customers.index', [
            'customers' => $customers,
            'origins' => CustomerOrigin::cases(),
            'origin' => $origin,
            'situation' => $situation,
            'search' => $search,
            'countByOrigin' => Customer::query()->selectRaw('origin, count(*) as total')->groupBy('origin')->toBase()->pluck('total', 'origin'),
            'stats' => [
                'debt' => $debtors->sum('balance'),
                'debtors' => $debtors->count(),
                'waiting' => Backorder::query()->waiting()->count(),
                'ready' => Backorder::query()->ready()->count(),
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('erp.customers.create', ['customer' => new Customer(['origin' => CustomerOrigin::Store])]);
    }

    /**
     * Desde el ERP vuelve a la ficha; desde el POS responde JSON para seguir con la venta.
     */
    public function store(CustomerRequest $request): RedirectResponse|JsonResponse
    {
        $customer = Customer::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json($customer->forPos(), 201);
        }

        return redirect()
            ->route('erp.customers.show', $customer)
            ->with('success', "Cliente \"{$customer->name}\" creado.");
    }

    /**
     * Ficha del cliente: saldo, cuenta corriente, encargos y últimas compras.
     */
    public function show(Customer $customer): View
    {
        return view('erp.customers.show', [
            'customer' => $customer,
            'balance' => $customer->balance,
            'entries' => $this->statement($customer),
            'backorders' => $customer->backorders()
                ->with(['product', 'customer', 'sale'])
                ->withSum('deposits as deposit', 'amount')
                ->orderByRaw('case when status = ? then 0 else 1 end', [BackorderStatus::Waiting->value])
                ->latest()
                ->latest('id')
                ->get(),
            'sales' => $customer->sales()->withSum('items as units', 'quantity')->latest()->latest('id')->limit(10)->get(),
            'salesCount' => $customer->sales()->count(),
            'salesTotal' => (float) $customer->sales()->sum('total'),
            'canDelete' => ! $customer->hasHistory(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Customer $customer): View
    {
        return view('erp.customers.edit', compact('customer'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()
            ->route('erp.customers.show', $customer)
            ->with('success', 'Cambios guardados.');
    }

    /**
     * Solo se puede borrar un cliente sin historia (igual que los proveedores).
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->hasHistory()) {
            return back()->with('error', 'No se puede eliminar: el cliente tiene ventas, movimientos o encargos.');
        }

        $customer->delete();

        return redirect()
            ->route('erp.customers.index')
            ->with('success', "Cliente \"{$customer->name}\" eliminado.");
    }

    /**
     * Cuenta corriente con el saldo acumulado, lo más reciente primero.
     * De las ventas entra solo lo que quedó sin pagar; las pagadas enteras no mueven la cuenta.
     *
     * @return Collection<int, array{date: CarbonInterface, description: string, url: ?string, debit: float, credit: float, balance: float}>
     */
    private function statement(Customer $customer): Collection
    {
        $sales = $customer->sales()->where('on_account', '>', 0)->get()->map(fn (Sale $sale) => [
            'date' => $sale->created_at->copy()->startOfDay(),
            'created_at' => $sale->created_at,
            'description' => "Venta {$sale->number} · total ".money($sale->total).' · pagó '.money($sale->total - $sale->on_account),
            'url' => route('pos.sales.show', $sale),
            'debit' => (float) $sale->on_account,
            'credit' => 0.0,
        ]);

        $movements = $customer->movements()->get()->map(function (CustomerMovement $movement) {
            $isPayment = $movement->type === CustomerMovementType::Payment;

            return [
                'date' => $movement->date,
                'created_at' => $movement->created_at,
                'description' => collect([$movement->type->label(), $movement->method?->label(), $movement->note])->filter()->implode(' · '),
                'url' => null,
                'debit' => $isPayment ? 0.0 : (float) $movement->amount,
                'credit' => $isPayment ? (float) $movement->amount : 0.0,
            ];
        });

        $balance = 0.0;

        return $sales->toBase()->concat($movements)
            ->sortBy([['date', 'asc'], ['created_at', 'asc']])
            ->map(function (array $entry) use (&$balance) {
                $balance = round($balance + $entry['debit'] - $entry['credit'], 2);

                return [...$entry, 'balance' => $balance];
            })
            ->reverse()
            ->values();
    }
}
