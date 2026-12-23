<x-layouts.shop title="Preguntas frecuentes" description="Cómo comprar, formas de pago, envíos y cambios.">
    <section class="mx-auto max-w-3xl px-4 pt-16 sm:px-6">
        <div class="text-center">
            <p class="shop-eyebrow">Resolvé tus dudas</p>
            <h1 class="mt-4 font-display text-4xl sm:text-5xl"><span class="italic">Preguntas</span> <b>frecuentes.</b></h1>
        </div>

        {{-- Un link a una pregunta (#envios, #cambios) la abre, además de llevar hasta ella --}}
        <div x-data x-init="document.getElementById(location.hash.slice(1))?.setAttribute('open', '')"
             @hashchange.window="document.getElementById(location.hash.slice(1))?.setAttribute('open', '')">
            <x-shop.faq-list :faqs="$faqs" class="mt-12" />
        </div>
        <p class="mt-8 text-center text-sm"><a href="{{ route('shop.policies') }}" class="font-medium underline underline-offset-4 hover:text-sand">Ver envíos, cambios y devoluciones</a></p>

        @if ($settings->whatsappUrl())
            <div class="mt-16 rounded-[2.5rem] bg-sand-light px-8 py-14 text-center">
                <h2 class="font-display text-3xl"><span class="italic">¿Te quedó</span> <b>alguna duda?</b></h2>
                <p class="mt-4 text-sm text-ink/60">Escribinos y te respondemos por WhatsApp.</p>
                <a href="{{ $settings->whatsappUrl('¡Hola! Tengo una consulta.') }}" target="_blank" rel="noopener" class="shop-btn mt-8">
                    <x-icon name="chat" class="size-4" />
                    Consultar por WhatsApp
                </a>
            </div>
        @endif
    </section>
</x-layouts.shop>
