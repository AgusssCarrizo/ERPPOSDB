{{--
    Envíos y cambios. Los dos primeros textos se editan desde ERP → Tienda online (vacío = no se muestra).
    El de arrepentimiento es fijo: lo exige la ley y no depende de la política de cambios del local.
--}}
<x-layouts.shop title="Envíos y cambios" description="Cómo enviamos tus compras, cambios y devoluciones.">
    @php $store = \App\Models\StoreSetting::current(); @endphp

    <section class="mx-auto max-w-3xl px-4 pt-12 sm:px-6">
        <nav class="flex items-center gap-1.5 text-[11px] font-medium tracking-[0.15em] text-ink/50 uppercase">
            <a href="{{ route('shop.home') }}" class="hover:text-ink">Inicio</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">Envíos y cambios</span>
        </nav>

        <h1 class="mt-6 font-display text-4xl sm:text-5xl">Envíos y <span class="italic">cambios</span></h1>

        <div class="mt-10 space-y-6">
            @if ($store->shipping_policy)
                <article class="rounded-[2rem] bg-white p-6 sm:p-8">
                    <h2 class="flex items-center gap-3 font-display text-2xl"><x-icon name="truck" class="text-sand" /> Envíos</h2>
                    <p class="mt-4 leading-relaxed whitespace-pre-line text-ink/70">{{ $store->shipping_policy }}</p>
                </article>
            @endif

            @if ($store->returns_policy)
                <article class="rounded-[2rem] bg-white p-6 sm:p-8">
                    <h2 class="flex items-center gap-3 font-display text-2xl"><x-icon name="arrow-path" class="text-sand" /> Cambios</h2>
                    <p class="mt-4 leading-relaxed whitespace-pre-line text-ink/70">{{ $store->returns_policy }}</p>
                </article>
            @endif

            <article class="rounded-[2rem] bg-white p-6 sm:p-8">
                <h2 class="flex items-center gap-3 font-display text-2xl"><x-icon name="shield-check" class="text-sand" /> Arrepentimiento de compra</h2>
                <p class="mt-4 leading-relaxed text-ink/70">
                    Además de los cambios, si compraste online podés arrepentirte y devolver el producto dentro de los
                    {{ \App\Models\Withdrawal::LEGAL_DAYS }} días corridos desde que lo recibiste, sin dar motivos.
                    Los gastos de la devolución corren por nuestra cuenta (Ley 24.240, art. 34).
                </p>
                <a href="{{ route('shop.withdrawals.create') }}" class="shop-btn-outline mt-6">Botón de arrepentimiento</a>
            </article>
        </div>

        @if ($store->whatsappUrl())
            <p class="mt-10 text-center text-sm text-ink/60">
                ¿Te quedó una duda?
                <a href="{{ $store->whatsappUrl('¡Hola! Tengo una consulta sobre envíos y cambios.') }}" target="_blank" rel="noopener" class="font-medium text-ink underline underline-offset-4">Escribinos por WhatsApp</a>
            </p>
        @endif
    </section>
</x-layouts.shop>
