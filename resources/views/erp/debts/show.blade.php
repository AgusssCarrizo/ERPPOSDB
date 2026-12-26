<x-layouts.app :title="$debt->name">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.debts.index') }}" class="hover:text-zinc-900">Deudas y reparto</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">{{ $debt->name }}</span>
    </x-slot:breadcrumbs>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('erp.debts.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <div class="min-w-0">
                <h1 class="break-words sm:truncate text-2xl font-semibold tracking-tight">{{ $debt->name }}</h1>
                <p class="text-sm text-zinc-500">{{ collect([$debt->date->format('d/m/Y'), $debt->partner ? "La puso {$debt->partner->name}" : null, $debt->note])->filter()->implode(' · ') }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('erp.debts.edit', $debt) }}" class="btn-secondary"><x-icon name="pencil" class="size-4" /> Editar</a>
            @if ($debt->balance > 0)
                <a href="{{ route('erp.debts.payments.create', $debt) }}" class="btn-primary"><x-icon name="banknotes" class="size-4" /> Devolver</a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
        <x-stat-card label="Deuda" :value="money($debt->amount)" icon="receipt" />
        <x-stat-card label="Devuelto" :value="money($debt->paid)" icon="check" tone="emerald" />
        <x-stat-card label="Falta devolver" :value="money($debt->balance)" icon="banknotes" :tone="$debt->balance > 0 ? 'rose' : 'emerald'" />
    </div>

    <section class="card mt-6 overflow-hidden">
        <header class="card-header"><h2 class="font-medium">Devoluciones</h2></header>
        @if ($payments->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-zinc-500">Todavía no se devolvió nada.</p>
        @else
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($payments as $payment)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="text-zinc-600">
                            <span class="tabular-nums">{{ $payment->date->format('d/m/Y') }}</span>
                            · {{ collect([$payment->distribution_id ? 'En un reparto' : 'Devolución suelta', $payment->method->label(), $payment->note])->filter()->implode(' · ') }}
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="font-medium whitespace-nowrap tabular-nums">{{ money($payment->amount) }}</span>
                            {{-- Las de un reparto se eliminan con el reparto entero --}}
                            @unless ($payment->distribution_id)
                                <form method="POST" action="{{ route('erp.debts.payments.destroy', [$debt, $payment]) }}" onsubmit="return confirm('¿Eliminar esta devolución?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn hover:bg-rose-50 hover:text-rose-600" title="Eliminar"><x-icon name="trash" class="size-4" /></button>
                                </form>
                            @endunless
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($payments->isEmpty())
        <form method="POST" action="{{ route('erp.debts.destroy', $debt) }}" class="mt-6" onsubmit="return confirm('¿Eliminar esta deuda?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-700">Eliminar deuda</button>
        </form>
    @endif
</x-layouts.app>
