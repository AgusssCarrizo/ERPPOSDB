@php $title = $expense->exists ? 'Editar gasto' : 'Agregar gasto'; @endphp

<x-layouts.app :title="$title">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('pos.cash.index') }}" class="hover:text-zinc-900">Caja</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">{{ $title }}</span>
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ $expense->exists ? route('pos.expenses.update', $expense) : route('pos.expenses.store') }}" class="mx-auto max-w-xl">
        @csrf
        @if ($expense->exists)
            @method('PUT')
        @endif

        <div class="mb-6 flex items-center gap-3">
            <a href="{{ route('pos.cash.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        </div>

        <section class="card">
            {{-- Si la mercadería se cargara acá, se restaría dos veces de la ganancia. --}}
            <p class="border-b border-zinc-200 px-5 py-4 text-sm text-zinc-500">
                ¿Compraste mercadería para vender? Cargala en
                <a href="{{ route('erp.purchases.create') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Compras</a>:
                suma el stock y no se descuenta dos veces de la ganancia.
            </p>

            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-form.field label="¿En qué gastaste?" for="description" required class="sm:col-span-2">
                    <input type="text" id="description" name="description" value="{{ old('description', $expense->description) }}" maxlength="255" class="form-input" placeholder="Ej: boleta de luz de noviembre" required autofocus>
                </x-form.field>

                <x-form.field label="Importe" for="amount" required>
                    <div class="relative">
                        <span class="input-prefix">$</span>
                        <input type="number" inputmode="decimal" step="0.01" min="0.01" id="amount" name="amount" value="{{ old('amount', $expense->amount) }}" class="form-input pl-7 tabular-nums" required>
                    </div>
                </x-form.field>

                <x-form.field label="Fecha" for="date" required>
                    <input type="date" id="date" name="date" value="{{ old('date', ($expense->date ?? today())->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-input" required>
                </x-form.field>

                <x-form.field label="Tipo de gasto" for="category" required>
                    <select id="category" name="category" class="form-input" required>
                        <option value="">Elegí…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected(old('category', $expense->category?->value) === $category->value)>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                </x-form.field>

                <x-form.field label="¿Cómo lo pagaste?" for="method" required>
                    <select id="method" name="method" class="form-input" required>
                        @foreach ($methods as $method)
                            <option value="{{ $method->value }}" @selected(old('method', $expense->method?->value) === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </select>
                </x-form.field>
            </div>
        </section>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('pos.cash.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">{{ $expense->exists ? 'Guardar cambios' : 'Agregar gasto' }}</button>
        </div>
    </form>
</x-layouts.app>
