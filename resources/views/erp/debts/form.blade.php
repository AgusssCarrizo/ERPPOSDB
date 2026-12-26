@php $title = $debt->exists ? 'Editar deuda' : 'Cargar deuda'; @endphp

<x-layouts.app :title="$title">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.debts.index') }}" class="hover:text-zinc-900">Deudas y reparto</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">{{ $title }}</span>
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ $debt->exists ? route('erp.debts.update', $debt) : route('erp.debts.store') }}" class="mx-auto max-w-xl">
        @csrf
        @if ($debt->exists)
            @method('PUT')
        @endif

        <div class="mb-6 flex items-center gap-3">
            <a href="{{ $debt->exists ? route('erp.debts.show', $debt) : route('erp.debts.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        </div>

        <section class="card">
            {{-- Si se cargara también acá, la misma deuda estaría anotada dos veces. --}}
            <p class="border-b border-zinc-200 px-5 py-4 text-sm text-zinc-500">
                Plata que el negocio tiene que devolver. Lo que le debés a un proveedor por mercadería ya se anota solo al cargar la
                <a href="{{ route('erp.purchases.create') }}" class="font-medium text-indigo-600 hover:text-indigo-500">compra</a>.
            </p>

            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-form.field label="Nombre" for="name" required class="sm:col-span-2">
                    <input type="text" id="name" name="name" value="{{ old('name', $debt->name) }}" maxlength="120" class="form-input" placeholder="Ej: mercadería de marzo" required autofocus>
                </x-form.field>

                <x-form.field label="Importe" for="amount" required>
                    <div class="relative">
                        <span class="input-prefix">$</span>
                        <input type="number" inputmode="decimal" step="0.01" min="0.01" id="amount" name="amount" value="{{ old('amount', $debt->amount) }}" class="form-input pl-7 tabular-nums" required>
                    </div>
                </x-form.field>

                <x-form.field label="Fecha" for="date" required>
                    <input type="date" id="date" name="date" value="{{ old('date', ($debt->date ?? today())->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-input" required>
                </x-form.field>

                <x-form.field label="¿Quién puso la plata?" for="partner_id" class="sm:col-span-2" hint="Si fue uno de los socios, la devolución se suma a lo que cobró.">
                    <select id="partner_id" name="partner_id" class="form-input">
                        <option value="">Otra persona o empresa</option>
                        @foreach ($partners as $partner)
                            <option value="{{ $partner->id }}" @selected((int) old('partner_id', $debt->partner_id) === $partner->id)>{{ $partner->name }}</option>
                        @endforeach
                    </select>
                </x-form.field>

                <x-form.field label="Detalle" for="note" class="sm:col-span-2">
                    <input type="text" id="note" name="note" value="{{ old('note', $debt->note) }}" maxlength="255" class="form-input" placeholder="Opcional">
                </x-form.field>
            </div>
        </section>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ $debt->exists ? route('erp.debts.show', $debt) : route('erp.debts.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">{{ $debt->exists ? 'Guardar cambios' : 'Cargar deuda' }}</button>
        </div>
    </form>
</x-layouts.app>
