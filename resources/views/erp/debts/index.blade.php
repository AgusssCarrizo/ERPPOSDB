<x-layouts.app title="Deudas y reparto">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span> <span class="text-zinc-900">Deudas y reparto</span>
    </x-slot:breadcrumbs>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Deudas y reparto</h1>
            <p class="mt-1 text-sm text-zinc-500">Primero se devuelven las deudas del negocio; lo que sobra se reparte en partes iguales.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('erp.debts.create') }}" class="btn-secondary"><x-icon name="plus" class="size-4" /> Cargar deuda</a>
            <a href="{{ route('erp.distributions.create') }}" class="btn-primary"><x-icon name="banknotes" class="size-4" /> Repartir ganancias</a>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Deudas --}}
        <section class="card overflow-hidden lg:col-span-2">
            <header class="card-header flex items-center justify-between gap-4">
                <h2 class="font-medium">Deudas del negocio</h2>
                <p class="text-sm text-zinc-500">Falta devolver <span class="font-semibold whitespace-nowrap text-zinc-900 tabular-nums">{{ money($owed) }}</span></p>
            </header>
            @if ($debts->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm text-zinc-500">No hay deudas cargadas. La de proveedores se ve en Proveedores.</p>
                    <a href="{{ route('erp.debts.create') }}" class="btn-secondary mt-4"><x-icon name="plus" class="size-4" /> Cargar deuda</a>
                </div>
            @else
                <ul class="divide-y divide-zinc-100">
                    @foreach ($debts as $debt)
                        <li class="px-5 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                                <div class="min-w-0">
                                    <a href="{{ route('erp.debts.show', $debt) }}" class="font-medium hover:text-indigo-600">{{ $debt->name }}</a>
                                    <p class="text-xs text-zinc-500">{{ collect([$debt->date->format('d/m/Y'), $debt->partner ? "La puso {$debt->partner->name}" : null, $debt->note])->filter()->implode(' · ') }}</p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <p class="text-right tabular-nums">
                                        @if ($debt->balance > 0)
                                            <span class="font-semibold text-rose-600">{{ money($debt->balance) }}</span>
                                        @else
                                            <span class="font-medium text-emerald-600">Saldada</span>
                                        @endif
                                        <span class="block text-xs text-zinc-500">de {{ money($debt->amount) }}</span>
                                    </p>
                                    @if ($debt->balance > 0)
                                        <a href="{{ route('erp.debts.payments.create', $debt) }}" class="btn-secondary">Devolver</a>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ round($debt->paid / $debt->amount * 100, 1) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Socios --}}
        <section class="card">
            <header class="card-header">
                <h2 class="font-medium">Cobrado por cada uno</h2>
                <p class="text-sm text-zinc-500">Parte de cada uno: {{ percent(100 / max(1, $partners->count())) }}, fija.</p>
            </header>
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($partners as $partner)
                    @php
                        $profit = (float) $partner->shares_sum_amount;
                        $repaid = (float) $partner->repayments_sum_amount;
                    @endphp
                    <li class="px-5 py-4" x-data="{ editing: false }">
                        <div class="flex items-center justify-between gap-3" x-show="!editing">
                            <span class="flex min-w-0 items-center gap-1 font-medium">
                                <span class="truncate">{{ $partner->name }}</span>
                                <button type="button" class="icon-btn" title="Cambiar nombre" @click="editing = true; $nextTick(() => $refs.name.focus())"><x-icon name="pencil" class="size-4" /></button>
                            </span>
                            <span class="font-semibold whitespace-nowrap tabular-nums">{{ money($profit + $repaid) }}</span>
                        </div>
                        <form method="POST" action="{{ route('erp.partners.update', $partner) }}" class="flex gap-2" x-show="editing" x-cloak>
                            @csrf
                            @method('PATCH')
                            <input type="text" name="name" x-ref="name" value="{{ $partner->name }}" maxlength="60" class="form-input" aria-label="Nombre" required @keydown.escape="editing = false">
                            <button type="submit" class="btn-secondary">Guardar</button>
                        </form>
                        <dl class="mt-2 space-y-1 text-zinc-500">
                            <div class="flex justify-between gap-3"><dt>Ganancia</dt><dd class="tabular-nums">{{ money($profit) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>Plata devuelta</dt><dd class="tabular-nums">{{ money($repaid) }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- Repartos --}}
    <section class="card mt-6 overflow-hidden">
        <header class="card-header"><h2 class="font-medium">Repartos</h2></header>
        @if ($distributions->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-zinc-500">Todavía no repartieron ganancias.</p>
        @else
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($distributions as $distribution)
                    <li class="px-5 py-4">
                        <div class="flex items-center justify-between gap-4">
                            <p class="text-zinc-600">
                                <span class="font-medium text-zinc-900 tabular-nums">{{ $distribution->date->format('d/m/Y') }}</span>
                                · {{ collect([$distribution->method->label(), $distribution->note])->filter()->implode(' · ') }}
                            </p>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold whitespace-nowrap tabular-nums">{{ money($distribution->amount) }}</span>
                                <form method="POST" action="{{ route('erp.distributions.destroy', $distribution) }}" onsubmit="return confirm('¿Eliminar este reparto? Las deudas que se devolvieron ahí vuelven a subir.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn hover:bg-rose-50 hover:text-rose-600" title="Eliminar"><x-icon name="trash" class="size-4" /></button>
                                </form>
                            </div>
                        </div>
                        <ul class="mt-2 flex flex-wrap gap-2 text-xs">
                            @foreach ($distribution->debtPayments as $payment)
                                <li class="rounded-md bg-amber-50 px-2 py-1 text-amber-800 tabular-nums">Deuda {{ $payment->debt->name }}: {{ money($payment->amount) }}</li>
                            @endforeach
                            @foreach ($distribution->shares as $share)
                                <li class="rounded-md bg-emerald-50 px-2 py-1 text-emerald-800 tabular-nums">{{ $share->partner->name }}: {{ money($share->amount) }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
            @if ($distributions->hasPages())
                <div class="border-t border-zinc-200 px-5 py-3">{{ $distributions->links() }}</div>
            @endif
        @endif
    </section>
</x-layouts.app>
