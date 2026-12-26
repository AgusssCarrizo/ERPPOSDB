<x-layouts.app title="Anotar encargo">
    <x-slot:breadcrumbs>
        <span>ERP</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.backorders.index') }}" class="hover:text-zinc-900">Encargos</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">Nuevo</span>
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ route('erp.backorders.store') }}" class="mx-auto max-w-2xl"
          x-data="{ productId: @js((string) old('product_id', '')), deposit: @js(old('deposit', '')) }">
        @csrf

        <div class="mb-6 flex items-center gap-3">
            <a href="{{ $customerId ? route('erp.customers.show', $customerId) : route('erp.backorders.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Anotar encargo</h1>
                <p class="text-sm text-zinc-500">Un producto que el cliente quiere y todavía no tenés en stock.</p>
            </div>
        </div>

        <section class="card">
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <x-form.field label="Cliente" for="customer_id" required class="sm:col-span-2">
                    <select id="customer_id" name="customer_id" class="form-input" required>
                        <option value="">Elegí un cliente…</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((int) old('customer_id', $customerId) === $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('erp.customers.create') }}" class="mt-1.5 inline-block text-xs font-medium text-indigo-600 hover:text-indigo-500">¿No está? Cargalo primero</a>
                </x-form.field>

                <x-form.field label="Producto" for="product_id" class="sm:col-span-2">
                    <select id="product_id" name="product_id" x-model="productId" class="form-input">
                        <option value="">No está cargado: lo describo abajo</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((int) old('product_id') === $product->id)>{{ $product->name }} · {{ $product->sku }} · stock {{ $product->stock }}</option>
                        @endforeach
                    </select>
                </x-form.field>

                <x-form.field label="¿Qué encargó?" for="description" required class="sm:col-span-2" x-show="productId === ''"
                              hint="Como no está cargado en Productos, el sistema no puede avisarte cuando llegue.">
                    <input type="text" id="description" name="description" value="{{ old('description') }}" maxlength="255" class="form-input" :required="productId === ''" placeholder="Ej.: Juego de copas verdes x6">
                </x-form.field>

                <x-form.field label="Cantidad" for="quantity" required>
                    <input type="number" inputmode="numeric" id="quantity" name="quantity" value="{{ old('quantity', 1) }}" min="1" step="1" class="form-input tabular-nums" required>
                </x-form.field>

                <x-form.field label="Nota" for="notes">
                    <input type="text" id="notes" name="notes" value="{{ old('notes') }}" maxlength="255" class="form-input" placeholder="Color, para cuándo lo quiere…">
                </x-form.field>

                <x-form.field label="Seña" for="deposit" hint="Entra como pago y le queda a favor hasta que retire.">
                    <div class="relative">
                        <span class="input-prefix">$</span>
                        <input type="number" inputmode="decimal" id="deposit" name="deposit" x-model="deposit" min="0" step="0.01" class="form-input pl-7 tabular-nums" placeholder="Sin seña">
                    </div>
                </x-form.field>

                <x-form.field label="Pagó la seña con" for="deposit_method" x-show="Number(deposit) > 0" x-cloak>
                    <select id="deposit_method" name="deposit_method" class="form-input">
                        @foreach ($methods as $method)
                            <option value="{{ $method->value }}" @selected(old('deposit_method') === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </select>
                </x-form.field>
            </div>
        </section>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ $customerId ? route('erp.customers.show', $customerId) : route('erp.backorders.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">Anotar encargo</button>
        </div>
    </form>
</x-layouts.app>
