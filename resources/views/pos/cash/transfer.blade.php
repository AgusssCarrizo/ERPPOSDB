<x-layouts.app title="Pasar efectivo a Mercado Pago">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('pos.cash.index') }}" class="hover:text-zinc-900">Caja</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">Pasar efectivo a Mercado Pago</span>
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ route('pos.transfers.store') }}" class="mx-auto max-w-xl">
        @csrf

        <div class="mb-6 flex items-center gap-3">
            <a href="{{ route('pos.cash.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <h1 class="text-2xl font-semibold tracking-tight">Pasar efectivo a Mercado Pago</h1>
        </div>

        <section class="card">
            <p class="border-b border-zinc-200 px-5 py-4 text-sm text-zinc-500">
                Anotá acá el efectivo que ya depositaste en Mercado Pago. En la Caja baja el efectivo y sube Mercado Pago;
                no cuenta como venta ni como gasto.
            </p>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                <x-form.field label="Importe" for="amount" required>
                    <div class="relative">
                        <span class="input-prefix">$</span>
                        <input type="number" inputmode="decimal" step="0.01" min="0.01" id="amount" name="amount" value="{{ old('amount') }}" class="form-input pl-7 tabular-nums" required autofocus>
                    </div>
                </x-form.field>

                <x-form.field label="Fecha" for="date" required>
                    <input type="date" id="date" name="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-input" required>
                </x-form.field>

                <x-form.field label="Nota (opcional)" for="note" class="sm:col-span-2">
                    <input type="text" id="note" name="note" value="{{ old('note') }}" maxlength="255" class="form-input" placeholder="Ej: depósito en Rapipago">
                </x-form.field>
            </div>
        </section>

        <div class="form-actions mt-6 flex justify-end gap-3">
            <a href="{{ route('pos.cash.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">Pasar a Mercado Pago</button>
        </div>
    </form>
</x-layouts.app>
