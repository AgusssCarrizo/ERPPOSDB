{{-- Botón de arrepentimiento. Al enviarlo, en la misma página aparece el código de la solicitud. --}}
<x-layouts.shop title="Botón de arrepentimiento" description="Pedí la devolución de una compra online.">
    <section class="mx-auto max-w-2xl px-4 pt-12 sm:px-6">
        @if ($code)
            <div class="rounded-[2rem] bg-white px-6 py-10 text-center sm:px-12">
                <span class="mx-auto grid size-14 place-items-center rounded-full bg-sand-light text-sand">
                    <x-icon name="check" class="size-7" />
                </span>
                <h1 class="mt-6 font-display text-3xl sm:text-4xl">Recibimos tu <span class="italic">solicitud</span></h1>
                <p class="mt-6 text-sm text-ink/60">Tu código es</p>
                <p class="mt-1 text-2xl font-semibold tracking-wider">{{ $code }}</p>
                <p class="mx-auto mt-4 max-w-md text-sm leading-relaxed text-ink/60">
                    Guardalo o sacale una captura. Te vamos a contactar para coordinar la devolución.
                </p>
                @if ($whatsappUrl)
                    <a href="{{ $whatsappUrl }}" data-not-inquiry target="_blank" rel="noopener" class="shop-btn-outline mt-8">
                        <x-icon name="chat" class="size-4" /> Avisar por WhatsApp
                    </a>
                @endif
            </div>
        @else
            <h1 class="font-display text-4xl sm:text-5xl">Botón de <span class="italic">arrepentimiento</span></h1>
            <p class="mt-5 leading-relaxed text-ink/70">
                Si compraste en nuestra tienda online, tenés {{ \App\Models\Withdrawal::LEGAL_DAYS }} días corridos desde que recibiste
                el producto para arrepentirte y devolverlo, sin dar motivos y sin costo.
                Completá tus datos y te damos un código en el momento.
            </p>

            <form method="POST" action="{{ route('shop.withdrawals.store') }}" class="mt-8 space-y-5 rounded-[2rem] bg-white p-6 sm:p-8">
                @csrf
                @php $input = 'mt-1.5 w-full rounded-xl border border-ink/15 bg-cream/40 px-4 py-3 text-sm placeholder:text-ink/30 focus:border-sand focus:bg-white focus:outline-none'; @endphp
                <div>
                    <label for="customer_name" class="text-xs font-medium">Tu nombre</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="100" autocomplete="name" class="{{ $input }}">
                    @error('customer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="customer_contact" class="text-xs font-medium">Teléfono o email</label>
                    <input id="customer_contact" name="customer_contact" value="{{ old('customer_contact') }}" required maxlength="100" class="{{ $input }}">
                    @error('customer_contact') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="order_number" class="text-xs font-medium">Número de pedido <span class="font-normal text-ink/50">(si lo tenés)</span></label>
                    <input id="order_number" name="order_number" value="{{ old('order_number') }}" maxlength="40" placeholder="Ej.: P-000012" class="{{ $input }}">
                    @error('order_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reason" class="text-xs font-medium">¿Querés contarnos algo más? <span class="font-normal text-ink/50">(opcional)</span></label>
                    <textarea id="reason" name="reason" rows="3" maxlength="500" class="{{ $input }}">{{ old('reason') }}</textarea>
                    @error('reason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="shop-btn w-full cursor-pointer">Quiero arrepentirme de mi compra</button>
            </form>
        @endif
    </section>
</x-layouts.shop>
