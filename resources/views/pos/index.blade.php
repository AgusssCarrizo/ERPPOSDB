<x-layouts.app title="Vender">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span> <span class="text-zinc-900">Vender</span>
    </x-slot:breadcrumbs>

    <div x-data="posTerminal({
            products: @js($products),
            methods: @js(collect($methods)->map(fn ($method) => ['value' => $method->value, 'label' => $method->shortLabel(), 'icon' => $method->icon(), 'givesChange' => $method->givesChange()])),
            storeUrl: @js(route('pos.sales.store')),
            customers: @js($customers),
            customerId: @js($customerId),
            customerUrl: @js(route('erp.customers.store')),
            backorder: @js($backorder),
         })"
         @keydown.window.f2.prevent="$refs.search.focus()"
         @keydown.window.f9.prevent="charge()"
         class="grid grid-cols-1 gap-6 pb-20 lg:grid-cols-5 lg:pb-0">

        {{-- Productos --}}
        <section class="lg:col-span-3">
            <div class="relative">
                <span class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-zinc-400"><x-icon name="search" /></span>
                <input type="search" x-ref="search" x-model="query" @keydown.enter.prevent="searchEnter" autocomplete="off"
                       class="form-input py-3 pl-11 text-base" placeholder="Buscar por nombre, SKU o escanear código…  (F2)">
            </div>

            @if ($categories->isNotEmpty())
                <div class="no-scrollbar -mx-4 mt-3 flex gap-2 overflow-x-auto px-4 py-1 sm:mx-0 sm:flex-wrap sm:px-0">
                    <button type="button" @click="categoryId = null"
                            class="shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium transition"
                            :class="categoryId === null ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-100'">Todas</button>
                    @foreach ($categories as $category)
                        <button type="button" @click="categoryId = {{ $category->id }}"
                                class="shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium transition"
                                :class="categoryId === {{ $category->id }} ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-100'">{{ $category->name }}</button>
                    @endforeach
                </div>
            @endif

            <div x-show="notice" x-transition x-cloak class="mt-3 flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <x-icon name="warning" class="size-4 text-amber-600" /> <span x-text="notice"></span>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                <template x-for="product in results" :key="product.id">
                    <button type="button" @click="add(product)" :disabled="product.stock <= 0"
                            class="group relative flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white text-left transition hover:border-indigo-300 hover:shadow-sm disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-zinc-200 disabled:hover:shadow-none">
                        <div class="grid aspect-[4/3] place-items-center bg-zinc-100 text-zinc-300">
                            <template x-if="product.image"><img :src="product.image" alt="" loading="lazy" class="size-full object-cover"></template>
                            <template x-if="!product.image"><x-icon name="photo" class="size-8" /></template>
                        </div>
                        <div class="flex flex-1 flex-col p-3">
                            <span class="line-clamp-2 text-sm font-medium" x-text="product.name"></span>
                            <span class="mt-auto pt-2 text-base font-semibold tabular-nums" x-text="money(product.price)"></span>
                            <span class="text-xs" :class="product.stock <= 0 ? 'text-rose-600' : 'text-zinc-500'"
                                  x-text="product.stock <= 0 ? 'Sin stock' : `Stock: ${product.stock}`"></span>
                            <span x-show="product.colors.length" class="mt-1.5 flex flex-wrap gap-1">
                                <template x-for="color in product.colors" :key="color.id">
                                    <span class="size-3 rounded-full ring-1 ring-zinc-300" :style="`background-color: ${color.hex}`" :title="color.name"></span>
                                </template>
                            </span>
                        </div>
                        <span x-show="inCart(product)" x-text="inCart(product)" x-cloak
                              class="absolute top-2 right-2 grid size-7 place-items-center rounded-full bg-indigo-600 text-sm font-semibold text-white shadow"></span>
                    </button>
                </template>
            </div>

            <div x-show="!results.length" x-cloak class="mt-4 rounded-xl border border-dashed border-zinc-300 px-6 py-12 text-center text-sm text-zinc-500">
                @if ($products->isEmpty())
                    No hay productos activos para vender.
                    <a href="{{ route('erp.products.create') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Cargá uno</a>.
                @else
                    No hay productos que coincidan con la búsqueda.
                @endif
            </div>
        </section>

        {{-- Celular: resumen fijo abajo; abre la venta --}}
        <div x-show="cart.length || customer" x-cloak
             class="fixed inset-x-0 bottom-0 z-20 border-t border-zinc-200 bg-white p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:hidden">
            <button type="button" @click="openSale" class="btn-primary w-full justify-between py-3 text-base">
                <span x-text="cart.length ? `Ver venta · ${units} ${units === 1 ? 'unidad' : 'unidades'}` : `Venta de ${customer?.name}`" class="truncate"></span>
                <span class="tabular-nums" x-text="money(total)"></span>
            </button>
        </div>

        {{-- Venta actual: al costado en la compu; en el celular tapa la pantalla al abrirla --}}
        <aside class="max-lg:fixed max-lg:inset-0 max-lg:z-40 max-lg:overflow-y-auto max-lg:overscroll-contain max-lg:bg-white lg:sticky lg:top-24 lg:col-span-2 lg:self-start"
               :class="saleOpen || 'max-lg:hidden'">
            <button type="button" @click="closeSale" class="sticky top-0 z-30 flex w-full items-center gap-2 border-b border-zinc-200 bg-white px-4 py-3.5 text-sm font-medium text-indigo-600 lg:hidden">
                <x-icon name="arrow-left" class="size-5" /> Seguir agregando productos
            </button>
            <section class="card max-lg:rounded-none max-lg:border-0 lg:overflow-hidden">
                <header class="card-header flex items-center justify-between">
                    <h2 class="font-medium">Venta <span class="text-sm font-normal text-zinc-500" x-show="units" x-text="`· ${units} ${units === 1 ? 'unidad' : 'unidades'}`"></span></h2>
                    <button type="button" x-show="cart.length" x-cloak @click="clearCart" class="text-sm text-zinc-500 hover:text-rose-600">Vaciar</button>
                </header>

                {{-- Cliente (opcional; hace falta para dejar algo a cuenta) --}}
                <div class="border-b border-zinc-200 px-4 py-3">
                    <template x-if="customer">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium" x-text="customer.name"></p>
                                <p class="text-xs text-zinc-500">
                                    <span x-text="customer.origin"></span> ·
                                    <span class="tabular-nums" :class="customer.balance > 0 ? 'text-rose-600' : (customer.balance < 0 ? 'text-emerald-700' : '')" x-text="balanceText(customer.balance)"></span>
                                </p>
                                <p x-show="deliversBackorder" class="text-xs font-medium text-indigo-600">Entrega su encargo</p>
                            </div>
                            <button type="button" @click="setCustomer(null)" class="icon-btn size-7" title="Quitar cliente"><x-icon name="x" class="size-4" /></button>
                        </div>
                    </template>
                    <template x-if="!customer && !newCustomer">
                        <div class="relative" @click.outside="customerOpen = false">
                            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-zinc-400"><x-icon name="users" class="size-4" /></span>
                            <input type="search" x-model="customerQuery" @focus="customerOpen = true" @input="customerOpen = true" @keydown.escape="customerOpen = false"
                                   @keydown.enter.prevent="customerResults.length === 1 && setCustomer(customerResults[0].id)"
                                   autocomplete="off" class="form-input pl-9 text-sm" placeholder="Cliente (opcional)" aria-label="Cliente">
                            <div x-show="customerOpen" x-cloak class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-y-auto rounded-lg border border-zinc-200 bg-white py-1 text-sm shadow-lg">
                                <template x-for="option in customerResults" :key="option.id">
                                    <button type="button" @click="setCustomer(option.id)" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left hover:bg-zinc-50">
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium" x-text="option.name"></span>
                                            <span class="block truncate text-xs text-zinc-500" x-text="[option.origin, option.detail].filter(Boolean).join(' · ')"></span>
                                        </span>
                                        <span x-show="option.balance > 0" class="text-xs whitespace-nowrap text-rose-600 tabular-nums" x-text="`debe ${money(option.balance)}`"></span>
                                    </button>
                                </template>
                                <button type="button" x-show="customerQuery.trim()" @click="startCustomer"
                                        class="flex w-full items-center gap-2 px-3 py-2 text-left font-medium text-indigo-600 hover:bg-indigo-50">
                                    <x-icon name="plus" class="size-4" /> <span x-text="`Crear «${customerQuery.trim()}»`"></span>
                                </button>
                                <p x-show="!customerQuery.trim() && !customerResults.length" class="px-3 py-2 text-zinc-500">Escribí un nombre para crear el primero.</p>
                            </div>
                        </div>
                    </template>
                    {{-- Alta rápida: lo justo para poder escribirle después --}}
                    <template x-if="!customer && newCustomer">
                        <div class="space-y-3" @keydown.enter.prevent="createCustomer" @keydown.escape="newCustomer = null">
                            <p class="text-sm font-medium">Cliente nuevo</p>
                            <input type="text" x-model="newCustomer.name" maxlength="255" autocomplete="off" class="form-input text-sm" placeholder="Nombre" aria-label="Nombre">
                            <input type="tel" x-model="newCustomer.phone" x-init="$nextTick(() => $el.focus())" maxlength="50" autocomplete="off" class="form-input text-sm" placeholder="WhatsApp (opcional)" aria-label="WhatsApp">
                            <div class="grid grid-cols-2 gap-2" role="group" aria-label="¿De dónde es?">
                                @foreach (\App\Enums\CustomerOrigin::cases() as $origin)
                                    <button type="button" @click="newCustomer.origin = '{{ $origin->value }}'" @keydown.enter.stop :aria-pressed="newCustomer.origin === '{{ $origin->value }}'"
                                            class="flex items-center justify-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium transition"
                                            :class="newCustomer.origin === '{{ $origin->value }}' ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-zinc-300 text-zinc-700 hover:bg-zinc-50'">
                                        <x-icon :name="$origin->icon()" class="size-4" /> {{ $origin->label() }}
                                    </button>
                                @endforeach
                            </div>
                            <div class="flex gap-2">
                                <button type="button" @click="newCustomer = null" @keydown.enter.stop class="btn-secondary flex-1">Cancelar</button>
                                <button type="button" @click="createCustomer" @keydown.enter.stop :disabled="creatingCustomer || !newCustomer.name.trim()" class="btn-primary flex-1 disabled:opacity-50">Guardar cliente</button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Líneas --}}
                <div class="divide-y divide-zinc-100 lg:max-h-[40vh] lg:overflow-y-auto">
                    <template x-for="(line, index) in cart" :key="line.key">
                        <div class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-3 sm:flex-nowrap sm:items-start">
                                {{-- En el celular el nombre va en su propio renglón, entero --}}
                                <div class="w-full min-w-0 sm:w-auto sm:flex-1">
                                    <p class="text-sm sm:truncate font-medium" x-text="line.product.name"></p>
                                    <p x-show="line.color" class="flex items-center gap-1.5 text-xs font-medium text-zinc-700">
                                        <span class="size-3 shrink-0 rounded-full ring-1 ring-zinc-300" :style="`background-color: ${line.color?.hex}`"></span>
                                        <span x-text="line.color?.name"></span>
                                    </p>
                                    <p class="text-xs text-zinc-500 tabular-nums" x-text="money(line.product.price)"></p>
                                </div>
                                <div class="flex items-center rounded-md ring-1 ring-zinc-300">
                                    <button type="button" @click="decrement(line)" class="grid size-10 place-items-center text-zinc-500 hover:text-zinc-900 lg:size-8" title="Uno menos"><x-icon name="minus" class="size-4" /></button>
                                    <input type="number" inputmode="numeric" min="1" :max="available(line.product, line.color)" x-model.number="line.quantity" @change="fixQuantity(line)"
                                           class="w-12 border-0 bg-transparent p-0 text-center text-sm tabular-nums focus:ring-0 focus:outline-none" aria-label="Cantidad">
                                    <button type="button" @click="increment(line)" class="grid size-10 place-items-center text-zinc-500 hover:text-zinc-900 lg:size-8" title="Uno más"><x-icon name="plus" class="size-4" /></button>
                                </div>
                                <p class="ml-auto w-24 text-right text-sm sm:pt-1 font-medium tabular-nums" x-text="money(line.product.price * line.quantity)"></p>
                                <button type="button" @click="remove(index)" class="icon-btn size-7 hover:bg-rose-50 hover:text-rose-600" title="Quitar"><x-icon name="x" class="size-4" /></button>
                            </div>
                            <p x-show="lineError(index)" x-text="lineError(index)" x-cloak class="mt-1 text-xs text-rose-600"></p>
                        </div>
                    </template>

                    <div x-show="!cart.length" class="px-6 py-10 text-center text-sm text-zinc-500">
                        <span class="mx-auto mb-3 grid size-12 place-items-center rounded-full bg-zinc-100 text-zinc-400"><x-icon name="cart" class="size-6" /></span>
                        Tocá un producto o escaneá su código para empezar.
                    </div>
                </div>

                {{-- Totales --}}
                <div class="space-y-3 border-t border-zinc-200 p-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-zinc-500">Subtotal</span>
                        <span class="tabular-nums" x-text="money(subtotal)"></span>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="text-zinc-500">Descuento</span>
                        <div class="flex items-center gap-2">
                            <div class="flex rounded-md text-xs ring-1 ring-zinc-300">
                                <button type="button" @click="discountMode = '$'" class="rounded-l-md px-3.5 py-2 lg:px-2 lg:py-1" :class="discountMode === '$' ? 'bg-zinc-900 text-white' : 'text-zinc-500'">$</button>
                                <button type="button" @click="discountMode = '%'" class="rounded-r-md px-3.5 py-2 lg:px-2 lg:py-1" :class="discountMode === '%' ? 'bg-zinc-900 text-white' : 'text-zinc-500'">%</button>
                            </div>
                            <input type="number" inputmode="decimal" min="0" step="0.01" x-model="discountValue" class="form-input w-24 py-1 text-right tabular-nums" placeholder="0" aria-label="Descuento">
                        </div>
                    </div>
                    <p x-show="discount > 0" x-cloak class="-mt-1 text-right text-xs text-emerald-700 tabular-nums" x-text="`− ${money(discount)}`"></p>
                    <div class="flex items-end justify-between border-t border-zinc-200 pt-3">
                        <span class="font-medium">Total</span>
                        <span class="text-3xl font-semibold tracking-tight tabular-nums" x-text="money(total)"></span>
                    </div>
                </div>

                {{-- Pago --}}
                <div class="space-y-4 border-t border-zinc-200 bg-zinc-50/60 p-4">
                    <template x-if="!split">
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($methods as $method)
                                    <button type="button" @click="pick('{{ $method->value }}')"
                                            class="flex items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                                            :class="method === '{{ $method->value }}' ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm' : 'border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-50'">
                                        <x-icon :name="$method->icon()" class="size-5" /> {{ $method->shortLabel() }}
                                    </button>
                                @endforeach
                                <button type="button" x-show="customer" x-cloak @click="pick('account')"
                                        class="col-span-2 flex items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                                        :class="method === 'account' ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm' : 'border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-50'">
                                    <x-icon name="users" class="size-5" /> Todo a cuenta corriente
                                </button>
                            </div>

                            <button type="button" x-show="customer && customer.balance < 0 && total > 0" x-cloak @click="useCredit"
                                    class="w-full rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800 hover:bg-emerald-100"
                                    x-text="customer ? `Usar los ${money(-customer.balance)} que tiene a favor` : ''"></button>

                            {{-- Efectivo: con cuánto paga y vuelto --}}
                            <div x-show="isCash" x-cloak class="space-y-2">
                                <label for="tendered" class="block text-sm font-medium text-zinc-700">Paga con</label>
                                <div class="flex flex-wrap gap-2">
                                    <div class="relative min-w-32 flex-1">
                                        <span class="input-prefix">$</span>
                                        <input type="number" inputmode="decimal" id="tendered" min="0" step="0.01" x-model="tendered" class="form-input pl-7 tabular-nums" placeholder="Justo">
                                    </div>
                                    <template x-for="amount in cashSuggestions" :key="amount">
                                        <button type="button" @click="tendered = amount" class="btn-secondary px-2.5 tabular-nums" x-text="amount.toLocaleString('es-AR')"></button>
                                    </template>
                                </div>
                                <div x-show="change !== null" class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-emerald-800">
                                    <span class="text-sm font-medium">Vuelto</span>
                                    <span class="text-xl font-semibold tabular-nums" x-text="money(change)"></span>
                                </div>
                                <p x-show="missingCash !== null" class="text-sm text-rose-600" x-text="`Faltan ${money(missingCash)}`"></p>
                            </div>

                            <button type="button" @click="startSplit" x-show="cart.length" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                                <span x-text="customer ? 'Paga una parte, o dividir en varios medios' : 'Dividir el pago (ej.: parte efectivo, parte tarjeta)'"></span>
                            </button>
                        </div>
                    </template>

                    {{-- Pago dividido --}}
                    <template x-if="split">
                        <div class="space-y-2">
                            <p class="text-sm font-medium text-zinc-700">Pago dividido</p>
                            <template x-for="(payment, index) in splitPayments" :key="payment.key">
                                <div class="flex gap-2">
                                    <select x-model="payment.method" class="form-input flex-1" aria-label="Medio de pago">
                                        <template x-for="option in methods" :key="option.value">
                                            <option :value="option.value" x-text="option.label" :selected="option.value === payment.method"></option>
                                        </template>
                                    </select>
                                    <div class="relative w-32">
                                        <span class="input-prefix">$</span>
                                        <input type="number" inputmode="decimal" min="0" step="0.01" x-model="payment.amount" class="form-input pl-7 tabular-nums" aria-label="Importe">
                                    </div>
                                    <button type="button" @click="removeSplitPayment(index)" class="icon-btn mt-1 hover:bg-rose-50 hover:text-rose-600" title="Quitar"><x-icon name="x" class="size-4" /></button>
                                </div>
                            </template>
                            <div class="flex items-center justify-between pt-1 text-sm">
                                <button type="button" @click="addSplitPayment" x-show="splitPayments.length < 4" class="inline-flex items-center gap-1 font-medium text-indigo-600 hover:text-indigo-500">
                                    <x-icon name="plus" class="size-4" /> Otro medio
                                </button>
                                <span x-show="onAccount > 0" class="font-medium text-amber-700 tabular-nums" x-text="`A cuenta: ${money(onAccount)}`"></span>
                                <span x-show="!(onAccount > 0)" class="tabular-nums" :class="Math.abs(remaining) < 0.01 ? 'text-emerald-700' : 'font-medium text-rose-600'"
                                      x-text="Math.abs(remaining) < 0.01 ? 'Cubre el total ✓' : (remaining > 0 ? `Faltan ${money(remaining)}` : `Sobran ${money(-remaining)}`)"></span>
                            </div>
                            <p x-show="customer" class="text-xs text-zinc-500">Poné cuánto paga ahora: el resto va a su cuenta corriente.</p>
                            <button type="button" @click="stopSplit" class="text-sm text-zinc-500 hover:text-zinc-900">Pagar con un solo medio</button>
                        </div>
                    </template>

                    {{-- Cómo queda la cuenta del cliente --}}
                    <template x-if="customer && onAccount > 0">
                        <div class="flex items-center justify-between rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                            <span>Después de esta venta</span>
                            <span class="font-semibold tabular-nums" x-text="balanceText(customer.balance + onAccount)"></span>
                        </div>
                    </template>

                    <input type="text" x-model="notes" maxlength="255" class="form-input text-sm" placeholder="Nota (opcional)" aria-label="Nota">

                    <template x-if="generalErrors.length">
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                            <template x-for="message in generalErrors" :key="message"><p x-text="message"></p></template>
                        </div>
                    </template>

                    <button type="button" @click="charge" :disabled="blocker !== null || saving"
                            class="btn-primary w-full py-3 text-base disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-show="!saving" x-text="blocker ?? chargeLabel"></span>
                        <span x-show="saving" x-cloak>Registrando…</span>
                    </button>
                    <p class="text-center text-xs text-zinc-400 max-lg:hidden">F2 buscar · F9 cobrar</p>
                </div>
            </section>
        </aside>

        {{-- Elegir el color: en el celular sube desde abajo --}}
        <div x-show="colorPicker" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-900/50 sm:items-center sm:p-4" @keydown.escape.window="colorPicker && closeColorPicker()">
            <template x-if="colorPicker">
                <div class="flex max-h-[85vh] w-full max-w-lg flex-col rounded-t-2xl bg-white shadow-xl sm:rounded-2xl" @click.outside="closeColorPicker" role="dialog" aria-label="Elegir color">
                    <header class="flex items-start justify-between gap-3 border-b border-zinc-200 px-5 py-4">
                        <div class="min-w-0">
                            <h2 class="font-semibold">¿Cuál se lleva?</h2>
                            <p class="text-sm text-zinc-500" x-text="colorPicker.product.name"></p>
                        </div>
                        <button type="button" @click="closeColorPicker" class="icon-btn" title="Cerrar"><x-icon name="x" class="size-5" /></button>
                    </header>

                    <div class="grid grid-cols-1 gap-2 overflow-y-auto p-4 sm:grid-cols-2">
                        <template x-for="color in colorPicker.product.colors" :key="color.id">
                            <button type="button" @click="pickColor(color)" :disabled="inCart(colorPicker.product, color) >= available(colorPicker.product, color)"
                                    class="flex items-center gap-3 rounded-xl border border-zinc-200 p-2 text-left transition hover:border-indigo-400 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-zinc-200 disabled:hover:bg-white">
                                <span class="size-14 shrink-0 overflow-hidden rounded-lg ring-1 ring-zinc-200" :style="`background-color: ${color.hex}`">
                                    <template x-if="color.image"><img :src="color.image" alt="" class="size-full object-cover"></template>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium" x-text="color.name"></span>
                                    <span class="block text-xs tabular-nums" :class="available(colorPicker.product, color) > 0 ? 'text-zinc-500' : 'text-rose-600'"
                                          x-text="available(colorPicker.product, color) > 0 ? (unassigned(colorPicker.product) > 0 ? 'Sin contar por color' : `Stock: ${color.stock}`) : 'Agotado'"></span>
                                    <span x-show="inCart(colorPicker.product, color)" class="block text-xs font-medium text-indigo-600" x-text="`${inCart(colorPicker.product, color)} en esta venta`"></span>
                                </span>
                            </button>
                        </template>
                    </div>

                    <p x-show="unassigned(colorPicker.product) > 0" class="border-t border-amber-100 bg-amber-50 px-5 py-3 text-xs text-amber-800 sm:rounded-b-2xl">
                        Todavía no se cargó cuántas hay de cada uno. <a :href="colorPicker.product.url" class="font-medium underline">Cargarlo en la ficha</a>
                    </p>
                </div>
            </template>
        </div>

        {{-- Venta registrada --}}
        <div x-show="lastSale" x-cloak x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-zinc-900/50 p-4" @keydown.escape.window="lastSale && newSale()">
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-xl" @click.outside="newSale">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-emerald-100 text-emerald-600"><x-icon name="check" class="size-6" /></span>
                <h2 class="mt-4 text-lg font-semibold">Venta <span class="font-mono" x-text="lastSale?.number"></span> registrada</h2>
                <p class="mt-1 text-sm text-zinc-500">Total <span class="font-medium text-zinc-900 tabular-nums" x-text="money(lastSale?.total)"></span></p>

                <div x-show="lastSale?.change > 0" class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-emerald-800">
                    <p class="text-sm font-medium">Vuelto</p>
                    <p class="text-3xl font-semibold tabular-nums" x-text="money(lastSale?.change)"></p>
                </div>

                <div x-show="lastSale?.on_account > 0" class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <p>A cuenta de <span class="font-medium" x-text="lastSale?.customer?.name"></span>: <span class="font-semibold tabular-nums" x-text="money(lastSale?.on_account)"></span></p>
                    <p class="mt-0.5 text-xs">Su saldo: <span class="tabular-nums" x-text="balanceText(lastSale?.customer?.balance)"></span></p>
                </div>

                <div class="mt-6 grid gap-2">
                    <button type="button" x-ref="newSale" @click="newSale" class="btn-primary py-2.5">Nueva venta</button>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="printTicket" class="btn-secondary"><x-icon name="printer" class="size-4" /> Ticket</button>
                        <a :href="lastSale?.url" class="btn-secondary">Ver venta</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
