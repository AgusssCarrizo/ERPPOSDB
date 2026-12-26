@php
    use App\Enums\CustomerMovementType;

    $hints = [
        CustomerMovementType::Payment->value => 'Te paga lo que debe, o te deja plata a favor.',
        CustomerMovementType::Charge->value => 'Algo que te debe y no vendiste por el POS, por ejemplo lo que ya debía antes de usar el sistema.',
        CustomerMovementType::Refund->value => 'Le devolvés plata que tenía a favor, por ejemplo la seña de un encargo cancelado.',
    ];
@endphp

<x-layouts.app title="Cuenta corriente">
    <x-slot:breadcrumbs>
        <span>ERP</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.customers.index') }}" class="hover:text-zinc-900">Clientes</a> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.customers.show', $customer) }}" class="hover:text-zinc-900">{{ $customer->name }}</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">Registrar movimiento</span>
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ route('erp.customers.movements.store', $customer) }}" class="mx-auto max-w-xl"
          x-data="{ type: @js(old('type', $type->value)), amount: @js(old('amount', '')) }">
        @csrf

        <div class="mb-6 flex items-center gap-3">
            <a href="{{ route('erp.customers.show', $customer) }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Registrar movimiento</h1>
                <p class="text-sm text-zinc-500">{{ $customer->name }}</p>
            </div>
        </div>

        <section class="card">
            <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4">
                <span class="text-sm text-zinc-500">Saldo actual</span>
                <span class="text-right tabular-nums"><x-customer-balance :balance="$balance" /></span>
            </div>

            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-form.field label="Tipo" for="type" required class="sm:col-span-2">
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (CustomerMovementType::cases() as $option)
                            <label class="flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                                   :class="type === '{{ $option->value }}' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-zinc-300 text-zinc-700 hover:bg-zinc-50'">
                                <input type="radio" name="type" value="{{ $option->value }}" x-model="type" class="sr-only" @checked(old('type', $type->value) === $option->value)>
                                {{ $option->label() }}
                            </label>
                        @endforeach
                    </div>
                    @foreach ($hints as $value => $hint)
                        <p x-show="type === '{{ $value }}'" x-cloak class="mt-2 text-xs text-zinc-500">{{ $hint }}</p>
                    @endforeach
                </x-form.field>

                <x-form.field label="Importe" for="amount" required class="sm:col-span-2">
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <span class="input-prefix">$</span>
                            <input type="number" inputmode="decimal" step="0.01" min="0.01" id="amount" name="amount" x-model="amount" class="form-input pl-7 tabular-nums" required autofocus>
                        </div>
                        @if ($balance > 0)
                            <button type="button" class="btn-secondary whitespace-nowrap" x-show="type === 'payment'" @click="amount = @js($balance)">Paga todo</button>
                        @elseif ($balance < 0)
                            <button type="button" class="btn-secondary whitespace-nowrap" x-show="type === 'refund'" x-cloak @click="amount = @js(abs($balance))">Todo lo que tiene a favor</button>
                        @endif
                    </div>
                </x-form.field>

                <x-form.field label="Fecha" for="date" required>
                    <input type="date" id="date" name="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-input" required>
                </x-form.field>

                {{-- Una deuda no mueve plata: no lleva medio de pago --}}
                <x-form.field label="Medio de pago" for="method" required x-show="type !== 'charge'">
                    <select id="method" name="method" class="form-input">
                        @foreach ($methods as $method)
                            <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </select>
                </x-form.field>

                <x-form.field label="Detalle" for="note" class="sm:col-span-2">
                    <input type="text" id="note" name="note" value="{{ old('note') }}" maxlength="255" class="form-input" :required="type === 'charge'"
                           :placeholder="type === 'charge' ? 'De qué es la deuda' : 'Opcional'">
                </x-form.field>
            </div>
        </section>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('erp.customers.show', $customer) }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar</button>
        </div>
    </form>
</x-layouts.app>
