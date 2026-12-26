<x-layouts.app title="Devolver deuda">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.debts.index') }}" class="hover:text-zinc-900">Deudas y reparto</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">Devolver deuda</span>
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ route('erp.debts.payments.store', $debt) }}" class="mx-auto max-w-xl" x-data="{ amount: @js(old('amount', '')) }">
        @csrf

        <div class="mb-6 flex items-center gap-3">
            <a href="{{ route('erp.debts.show', $debt) }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Devolver deuda</h1>
                <p class="text-sm text-zinc-500">{{ $debt->name }}</p>
            </div>
        </div>

        <section class="card">
            <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4">
                <span class="text-sm text-zinc-500">Falta devolver</span>
                <span class="font-semibold text-rose-600 tabular-nums">{{ money($debt->balance) }}</span>
            </div>

            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-form.field label="Importe" for="amount" required class="sm:col-span-2">
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <span class="input-prefix">$</span>
                            <input type="number" inputmode="decimal" step="0.01" min="0.01" id="amount" name="amount" x-model="amount" class="form-input pl-7 tabular-nums" required autofocus>
                        </div>
                        <button type="button" class="btn-secondary whitespace-nowrap" @click="amount = @js($debt->balance)">Todo</button>
                    </div>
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

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('erp.debts.show', $debt) }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar</button>
        </div>
    </form>
</x-layouts.app>
