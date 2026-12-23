{{--
    Sobre nosotros (diseño "About Us" de UX Pilot). La historia y las tres fotos se cambian en ERP → Tienda online.
--}}
@php
    $values = [
        ['icon' => 'swatch', 'title' => 'Estética curada', 'text' => 'No es solo que sea lindo, es que transmita paz. Elegimos una paleta que armonice con tu hogar.'],
        ['icon' => 'home', 'title' => 'Funcionalidad', 'text' => 'Diseño que resuelve. Buscamos objetos que tengan el propósito de simplificar tus rutinas.'],
        ['icon' => 'heart', 'title' => 'Calidez humana', 'text' => 'Somos de pueblo y nos gusta que te sientas como en casa. Nuestra atención es siempre personal.'],
    ];
@endphp

<x-layouts.shop title="Sobre nosotros">
    {{-- Portada --}}
    <section class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
        <div class="relative grid min-h-[26rem] place-items-center overflow-hidden rounded-[2rem] bg-ink sm:min-h-[34rem] sm:rounded-[3rem]">
            <img src="{{ $settings->about_hero_image_url }}" alt="" class="absolute inset-0 size-full object-cover">
            {{-- Velo oscuro: el texto blanco se tiene que leer sobre cualquier foto --}}
            <div class="absolute inset-0 bg-black/45"></div>
            <div class="relative px-6 text-center text-white">
                <p class="text-[11px] font-semibold tracking-[0.3em] uppercase">Nuestra esencia</p>
                <h1 class="mt-5 font-display text-5xl leading-[1.05] sm:text-7xl">
                    <span class="italic">Crear hogares</span>
                    <span class="block font-bold">que respiren.</span>
                </h1>
            </div>
        </div>
    </section>

    {{-- Historia --}}
    <section class="mx-auto grid max-w-6xl items-center gap-16 px-4 py-24 sm:px-6 lg:grid-cols-2 lg:py-32">
        <div>
            <p class="shop-eyebrow">Desde el corazón de La Pampa</p>
            <h2 class="mt-4 font-display text-4xl sm:text-5xl">
                <span class="italic">Nuestra</span> <b class="border-b-4 border-sand">Historia.</b>
            </h2>
            <div class="mt-8 max-w-lg space-y-5 leading-relaxed text-ink/70 italic">
                {{-- Una línea en blanco en el texto del ERP = un párrafo nuevo --}}
                @foreach (preg_split('/\R\s*\R/', trim($settings->about_story ?: $settings::DEFAULT_ABOUT_STORY)) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        </div>

        <div class="relative mx-auto w-full max-w-md">
            <span class="absolute -top-8 -right-3 size-36 rounded-full bg-sand/40 sm:-right-8" aria-hidden="true"></span>
            <img src="{{ $settings->about_story_image_url }}" alt="" loading="lazy"
                 class="relative aspect-[4/5] w-full rounded-[2.5rem] object-cover object-[38%_50%] shadow-xl shadow-ink/10">
            <div class="absolute -bottom-8 left-4 max-w-56 rounded-[2rem] bg-white p-7 shadow-xl shadow-ink/10 sm:-left-8">
                <img src="{{ asset('images/logo-selah.png') }}" alt="" class="w-28">
                @if ($settings->address)
                    <p class="mt-4 text-xs leading-relaxed text-ink/60">{{ $settings->address }}</p>
                @endif
            </div>
        </div>
    </section>

    {{-- Valores --}}
    <section class="bg-shell py-24">
        <div class="mx-auto max-w-6xl px-4 text-center sm:px-6">
            <p class="shop-eyebrow">Lo que nos guía</p>
            <h2 class="mt-4 font-display text-4xl"><span class="italic">Nuestros</span> <b>Valores.</b></h2>
            <p class="mt-4 text-sm text-ink/60">La base de cada decisión que tomamos y de cada producto que elegimos para vos.</p>

            <div class="mt-16 grid gap-12 sm:grid-cols-3">
                @foreach ($values as $value)
                    <div>
                        <span class="mx-auto grid size-20 place-items-center rounded-3xl bg-cream text-sand">
                            <x-icon :name="$value['icon']" class="size-6" />
                        </span>
                        <h3 class="mt-7 text-sm font-bold tracking-[0.1em] uppercase">{{ $value['title'] }}</h3>
                        <p class="mx-auto mt-4 max-w-xs text-sm leading-relaxed text-ink/60">{{ $value['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Frase. En el diseño lleva foto y nombre de la fundadora: queda el logo hasta tener los reales. --}}
    <section class="mx-auto max-w-6xl px-4 pt-24 sm:px-6">
        <div class="flex flex-col items-center gap-10 rounded-[2.5rem] bg-ink px-8 py-16 text-center text-white sm:rounded-[4rem] md:flex-row md:gap-16 md:px-20 md:text-left">
            <span class="grid size-52 shrink-0 place-items-center rounded-full bg-cream ring-8 ring-white/10 md:size-64">
                <img src="{{ asset('images/logo-selah.png') }}" alt="{{ $settings::SHOP_NAME }}" class="w-36 md:w-44">
            </span>
            <div>
                <p class="shop-eyebrow">En qué creemos</p>
                <blockquote class="mt-5 font-display text-3xl leading-tight italic sm:text-5xl">
                    “Creemos en el poder de un hogar <b class="text-sand not-italic">ordenado</b> para una mente en calma.”
                </blockquote>
            </div>
        </div>
    </section>

    {{-- Selección --}}
    <section class="mx-auto grid max-w-6xl items-center gap-16 px-4 py-24 sm:px-6 lg:grid-cols-2 lg:py-32">
        <div>
            <p class="shop-eyebrow">El alma de Selah</p>
            <h2 class="mt-4 font-display text-4xl leading-[1.05] sm:text-5xl">
                <span class="italic">La Curaduría:</span>
                <span class="block font-bold">El arte de elegir.</span>
            </h2>
            <p class="mt-8 max-w-lg leading-relaxed text-ink/70 italic">
                No creemos en el consumo por impulso. Buscamos objetos que no solo se vean bien en una foto,
                sino piezas que resistan el paso del tiempo y aporten un valor real a tu rutina diaria.
            </p>
            <div class="mt-12 grid gap-8 sm:grid-cols-2">
                <div>
                    <p class="font-display text-xl font-bold text-sand italic">01.</p>
                    <h3 class="mt-3 text-xs font-bold tracking-[0.1em] uppercase">Inspiración</h3>
                    <p class="mt-3 text-sm leading-relaxed text-ink/60">Buscamos tendencias que se adapten a la calidez de nuestro estilo local.</p>
                </div>
                <div>
                    <p class="font-display text-xl font-bold text-sand italic">02.</p>
                    <h3 class="mt-3 text-xs font-bold tracking-[0.1em] uppercase">Uso diario</h3>
                    <p class="mt-3 text-sm leading-relaxed text-ink/60">Elegimos pensando en que cada cosa sea tan útil como linda.</p>
                </div>
            </div>
        </div>

        <div class="relative mx-auto w-full max-w-lg">
            <img src="{{ $settings->about_curation_image_url }}" alt="" loading="lazy"
                 class="aspect-square w-full rounded-[2.5rem] object-cover object-right shadow-xl shadow-ink/10">
            <div class="absolute -top-6 left-4 max-w-52 rounded-3xl bg-white p-5 shadow-lg shadow-ink/10 sm:-left-6">
                <p class="text-xs font-bold tracking-[0.1em] text-sand uppercase">Cuidado al detalle</p>
                <p class="mt-2 text-xs leading-relaxed text-ink/60">Cada objeto lo elegimos nosotros para nuestra tienda.</p>
            </div>
        </div>
    </section>

    {{-- Llamado al catálogo --}}
    <section class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="rounded-[2.5rem] bg-sand-light px-8 py-20 text-center">
            <h2 class="font-display text-4xl sm:text-5xl"><span class="italic">¿Listo para transformar</span> <b>tu hogar?</b></h2>
            <p class="mx-auto mt-5 max-w-md text-sm leading-relaxed text-ink/60">Descubrí piezas seleccionadas para inspirar calma y orden en cada rincón.</p>
            <a href="{{ route('shop.products.index') }}" class="shop-btn mt-8">
                Ver catálogo
                <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>
    </section>
</x-layouts.shop>
