<x-layouts.app title="Repartir ganancias">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.debts.index') }}" class="hover:text-zinc-900">Deudas y reparto</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">Repartir ganancias</span>
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ route('erp.distributions.store') }}" class="mx-auto max-w-2xl"
          x-data="distributionForm({
              amount: @js(old('amount', '')),
              debts: @js($debts->map(fn ($debt) => ['id' => $debt->id, 'balance' => $debt->balance])),
              payments: @js(old('payments')),
              partners: @js($partners->count()),
          })">
        @csrf

        <div class="mb-6 flex items-center gap-3">
            <a href="{{ route('erp.debts.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <h1 class="text-2xl font-semibold tracking-tight">Repartir ganancias</h1>
        </div>

        <section class="card">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-form.field label="¿Cuánta ganancia van a repartir?" for="amount" required class="sm:col-span-2">
                    <div class="relative">
                        <span class="input-prefix">$</span>
                        <input type="number" inputmode="decimal" step="0.01" min="0.01" id="amount" name="amount" x-model="amount" class="form-input pl-7 tabular-nums" required autofocus>
                    </div>
                    {{-- Solo de referencia: no descuenta lo que ya se repartió --}}
                    <p class="mt-2 text-xs text-zinc-500">
                        Ganancia final según la Caja:
                        @foreach ($profits as $label => $profit)
                            {{ mb_strtolower($label) }}
                            @if ($profit > 0)
                                <button type="button" class="font-medium text-indigo-600 tabular-nums hover:text-indigo-500" title="Usar este importe" @click="amount = @js($profit)">{{ money($profit) }}</button>{{ $loop->last ? '.' : ',' }}
                            @else
                                <span class="tabular-nums">{{ ($profit < 0 ? '− ' : '').money(abs($profit)) }}</span>{{ $loop->last ? '.' : ',' }}
                            @endif
                        @endforeach
                        Ya tiene restados los gastos, incluidos los retiros fijos si los cargaste como Sueldos. No descuenta repartos anteriores.
                    </p>
                </x-form.field>

                <x-form.field label="Fecha" for="date" required>
                    <input type="date" id="date" name="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-input" required>
                </x-form.field>

                <x-form.field label="Medio de pago" for="method" required>
                    <select id="method" name="method" class="form-input">
                        @foreach ($methods as $method)
                            <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </select>
                </x-form.field>

                <x-form.field label="Detalle" for="note" class="sm:col-span-2">
                    <input type="text" id="note" name="note" value="{{ old('note') }}" maxlength="255" class="form-input" placeholder="Opcional">
                </x-form.field>
            </div>
        </section>

        @if ($debts->isNotEmpty())
            <section class="card mt-6">
                <header class="card-header flex items-center justify-between gap-4">
                    <div>
                        <h2 class="font-medium">1. Devolver deudas</h2>
                        <p class="text-sm text-zinc-500">Se completa solo, empezando por la más vieja. Podés cambiar cuánto va a cada una.</p>
                    </div>
                    <button type="button" class="btn-secondary whitespace-nowrap" x-show="manual" x-cloak @click="fill(true)">Recalcular</button>
                </header>
                <div class="divide-y divide-zinc-100">
                    @foreach ($debts as $debt)
                        <div class="px-5 py-3">
                            <div class="flex items-center justify-between gap-4">
                                <label for="payment-{{ $debt->id }}" class="min-w-0 text-sm">
                                    <span class="block truncate font-medium">{{ $debt->name }}</span>
                                    <span class="text-xs text-zinc-500 tabular-nums">Se deben <span class="whitespace-nowrap">{{ money($debt->balance) }}</span></span>
                                </label>
                                <div class="relative w-44 shrink-0">
                                    <span class="input-prefix">$</span>
                                    <input type="number" inputmode="decimal" step="0.01" min="0" max="{{ $debt->balance }}" id="payment-{{ $debt->id }}" name="payments[{{ $debt->id }}]"
                                           x-model="payments[{{ $debt->id }}]" @input="manual = true" class="form-input pl-7 text-right tabular-nums" placeholder="0">
                                </div>
                            </div>
                            @error("payments.{$debt->id}")
                                <p class="mt-1.5 text-right text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="card mt-6">
            <header class="card-header flex items-center justify-between gap-4">
                <h2 class="font-medium">{{ $debts->isNotEmpty() ? '2. ' : '' }}Repartir el resto en partes iguales</h2>
                <span class="font-semibold whitespace-nowrap tabular-nums" x-text="money(Math.max(0, rest) / 100)"></span>
            </header>
            <dl class="divide-y divide-zinc-100 text-sm">
                @foreach ($partners as $partner)
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt>{{ $partner->name }}</dt>
                        <dd class="font-medium tabular-nums" x-text="money(share({{ $loop->index }}))"></dd>
                    </div>
                @endforeach
            </dl>
            <p class="border-t border-zinc-100 px-5 py-3 text-sm text-rose-600" x-show="rest < 0" x-cloak>Estás devolviendo más de lo que hay para repartir.</p>
            @error('payments')
                <p class="border-t border-zinc-100 px-5 py-3 text-sm text-rose-600" x-show="rest >= 0">{{ $message }}</p>
            @enderror
        </section>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('erp.debts.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary" :disabled="rest < 0">Registrar reparto</button>
        </div>
    </form>
</x-layouts.app>
