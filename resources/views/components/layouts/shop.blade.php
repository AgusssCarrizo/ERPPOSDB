{{--
    Layout de la tienda online. $store (configuración) y $menuCategories los comparte
    el View::composer de AppServiceProvider.
--}}
@props(['title' => null, 'description' => null])

<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title ? $title.' · ' : '' }}{{ $store::SHOP_NAME }}</title>
    <meta name="description" content="{{ $description ?? $store->about_text }}">

    <link rel="icon" type="image/png" href="{{ asset('images/icono-selah.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icono-selah.png') }}">

    @fonts(['playfair-display', 'jost'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-cream font-shop text-ink antialiased" data-cart-count="{{ $cartCount }}" data-visit-url="{{ route('shop.visits.store', absolute: false) }}">

    {{-- Barra de anuncios --}}
    @if ($store->announcement)
        {{-- Sin mayúsculas sostenidas: una frase larga en MAYÚSCULAS cuesta leerla de un vistazo --}}
        <div class="bg-ink px-4 py-2 text-center text-xs font-medium tracking-wide text-white sm:text-[13px]">
            {{ $store->announcement }}
        </div>
    @endif

    {{-- Encabezado: búsqueda · logo · redes (en el celular, logo a la izquierda y redes a la derecha) --}}
    <header class="sticky top-0 z-30 border-b border-ink/5 bg-cream/90 backdrop-blur">
        <div class="mx-auto grid max-w-7xl grid-cols-[auto_1fr] items-center gap-4 px-4 py-3 sm:grid-cols-[1fr_auto_1fr] sm:px-6 lg:px-8">
            <form action="{{ route('shop.products.index') }}" method="GET" class="relative hidden max-w-xs sm:block">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-ink/40" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="¿Qué estás buscando?"
                       class="w-full rounded-full border border-transparent bg-white/70 py-2.5 pr-4 pl-10 text-sm placeholder:text-ink/40 focus:border-sand focus:bg-white focus:outline-none">
            </form>

            <a href="{{ route('shop.home') }}" title="{{ $store::SHOP_NAME }}">
                {{-- Sin el renglón "bazar · blanquería · artesanías": a este tamaño no se lee (va completo en el pie) --}}
                <img src="{{ asset('images/logo-selah.png') }}" alt="{{ $store::SHOP_NAME }}" width="800" height="349" class="h-auto w-32 sm:w-40">
            </a>

            <nav class="flex items-center justify-end gap-1">
                {{-- Carrito: el número sale del store de Alpine, así se actualiza sin recargar --}}
                <a href="{{ route('shop.cart.index') }}" class="relative order-last grid size-10 place-items-center rounded-full transition hover:bg-white" title="Carrito">
                    <x-icon name="shopping-bag" />
                    <span x-data x-show="$store.cart.count > 0" x-text="$store.cart.count" @if ($cartCount === 0) style="display: none" @endif
                          class="absolute -top-0.5 -right-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-ink px-1 text-[10px] font-semibold text-white tabular-nums">{{ $cartCount }}</span>
                </a>
                @if ($store->instagramUrl())
                    <a href="{{ $store->instagramUrl() }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full transition hover:bg-white" title="Instagram">
                        <x-icon name="instagram" />
                    </a>
                @endif
                @if ($store->whatsappUrl())
                    <a href="{{ $store->whatsappUrl() }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full transition hover:bg-white" title="WhatsApp">
                        <x-icon name="chat" />
                    </a>
                @endif
            </nav>
        </div>

        {{-- En el celular la búsqueda va debajo --}}
        <form action="{{ route('shop.products.index') }}" method="GET" class="px-4 pb-3 sm:hidden">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-ink/40" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="¿Qué estás buscando?"
                       class="w-full rounded-full bg-white/70 py-2.5 pr-4 pl-10 text-sm placeholder:text-ink/40 focus:bg-white focus:outline-none">
            </div>
        </form>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Aviso al agregar al carrito (o un error). Sin JavaScript llega como mensaje de la sesión. --}}
    <div x-data @if (session('cart_message')) x-init="$store.cart.notify(@js(session('cart_message')))" @endif
         x-show="$store.cart.message" x-transition style="display: none"
         class="fixed inset-x-4 bottom-4 z-50 mx-auto flex max-w-md items-center gap-3 rounded-2xl bg-ink px-5 py-4 text-sm text-white shadow-2xl">
        <x-icon name="shopping-bag" class="size-5 shrink-0" ::class="$store.cart.error ? 'text-rose-300' : 'text-sand'" />
        <p class="flex-1" x-text="$store.cart.message"></p>
        @unless (request()->routeIs('shop.cart.index'))
            <a href="{{ route('shop.cart.index') }}" x-show="! $store.cart.error" class="shrink-0 rounded-full bg-white px-4 py-2 text-[11px] font-semibold tracking-[0.12em] text-ink uppercase">Ver carrito</a>
        @endunless
    </div>

    {{-- Pie --}}
    <footer class="mt-20 bg-ink text-white/70">
        {{-- Cuatro columnas: marca · Tienda (categorías en dos columnas) · Ayuda · Contacto --}}
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:grid-cols-2 sm:px-6 lg:grid-cols-[1.1fr_1.4fr_1fr_1fr] lg:px-8">
            <div>
                <a href="{{ route('shop.home') }}" class="inline-block" title="{{ $store::SHOP_NAME }}">
                    {{-- El logo es oscuro: brightness-0 + invert lo pasa a blanco para el fondo negro --}}
                    <img src="{{ asset('images/logo-selah-completo.png') }}" alt="{{ $store::SHOP_NAME }}" width="1000" height="530" class="h-auto w-56 brightness-0 invert">
                </a>
                @if ($store->about_text)
                    <p class="mt-5 max-w-xs text-sm leading-relaxed">{{ $store->about_text }}</p>
                @endif
                <div class="mt-6 flex gap-2">
                    @if ($store->instagramUrl())
                        <a href="{{ $store->instagramUrl() }}" target="_blank" rel="noopener" class="grid size-9 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white hover:text-ink" title="Instagram">
                            <x-icon name="instagram" class="size-4" />
                        </a>
                    @endif
                    @if ($store->whatsappUrl())
                        <a href="{{ $store->whatsappUrl() }}" target="_blank" rel="noopener" class="grid size-9 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white hover:text-ink" title="WhatsApp">
                            <x-icon name="chat" class="size-4" />
                        </a>
                    @endif
                </div>
            </div>

            <div>
                <h3 class="text-[11px] font-semibold tracking-[0.3em] text-sand uppercase">Tienda</h3>
                <ul class="mt-5 space-y-3 text-sm">
                    <li><a href="{{ route('shop.products.index') }}" class="font-medium text-white transition hover:text-sand">Todos los productos</a></li>
                    <li><a href="{{ route('shop.products.index', ['ofertas' => 1]) }}" class="font-medium text-white transition hover:text-sand">Ofertas</a></li>
                </ul>
                {{-- Las categorías en dos columnas para que la lista no se haga eterna --}}
                @if ($menuCategories->isNotEmpty())
                    <ul class="mt-3 columns-2 gap-6 text-sm">
                        @foreach ($menuCategories as $category)
                            <li class="mb-3 break-inside-avoid">
                                <a href="{{ route('shop.categories.show', $category) }}" class="transition hover:text-white">{{ $category->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <h3 class="text-[11px] font-semibold tracking-[0.3em] text-sand uppercase">Ayuda</h3>
                <ul class="mt-5 space-y-3 text-sm">
                    <li><a href="{{ route('shop.policies') }}" class="font-medium text-white transition hover:text-sand">Envíos y cambios</a></li>
                    @foreach ($store->benefits as $index => $benefit)
                        <li class="flex gap-2">
                            <x-icon :name="\App\Models\StoreSetting::BENEFIT_ICONS[$index] ?? 'check'" class="mt-0.5 size-4 text-white" />
                            {{ $benefit['title'] }}
                        </li>
                    @endforeach
                    @if ($store->address)
                        <li class="flex gap-2">
                            <x-icon name="map-pin" class="mt-0.5 size-4 text-white" />
                            {{ $store->address }}
                        </li>
                    @endif
                </ul>
                {{-- Obligatorio y a la vista desde la portada (Resolución 424/2020): no sacarlo ni achicarlo --}}
                <a href="{{ route('shop.withdrawals.create') }}"
                   class="mt-6 inline-flex rounded-full border border-white/40 px-5 py-3 text-sm font-medium text-white transition hover:bg-white hover:text-ink">
                    Botón de arrepentimiento
                </a>
            </div>

            <div>
                <h3 class="text-[11px] font-semibold tracking-[0.3em] text-sand uppercase">Contacto</h3>
                <ul class="mt-5 space-y-3 text-sm">
                    @if ($store->whatsappUrl())
                        <li><a href="{{ $store->whatsappUrl() }}" target="_blank" rel="noopener" class="transition hover:text-white">WhatsApp {{ $store->whatsapp }}</a></li>
                    @endif
                    @if ($store->instagramUrl())
                        <li><a href="{{ $store->instagramUrl() }}" target="_blank" rel="noopener" class="transition hover:text-white">Instagram {{ '@'.ltrim($store->instagram, '@') }}</a></li>
                    @endif
                </ul>

                {{-- Un botón, no un campo de texto: el mensaje se escribe en WhatsApp, no acá --}}
                @if ($store->whatsappUrl())
                    <p class="mt-8 text-sm font-medium text-white">¿Tenés dudas?</p>
                    <p class="mt-1 text-xs">Escribinos y te respondemos por WhatsApp.</p>
                    <a href="{{ $store->whatsappUrl('¡Hola! Tengo una consulta.') }}" target="_blank" rel="noopener"
                       class="mt-4 inline-flex items-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-medium whitespace-nowrap text-ink transition hover:bg-sand hover:text-white">
                        <x-icon name="chat" class="size-4" />
                        Consultar por WhatsApp
                    </a>
                @endif
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-6 text-[10px] font-semibold tracking-[0.2em] uppercase sm:flex-row sm:px-6 lg:px-8">
                <p>© {{ now()->year }} {{ $store::SHOP_NAME }}. Todos los derechos reservados.</p>
                <p class="flex items-center gap-1.5">Hecho con <x-icon name="heart" class="size-3.5 fill-rose-500 text-rose-500" /> para tu hogar</p>
            </div>
        </div>
    </footer>
</body>
</html>
