{{-- Preguntas que se abren y cierran con <details> (anda sin JavaScript). El id permite enlazar una: /preguntas-frecuentes#envios --}}
@props(['faqs'])

<div {{ $attributes->merge(['class' => 'space-y-4']) }}>
    @foreach ($faqs as $faq)
        <details id="{{ $faq['id'] }}" class="group scroll-mt-32 rounded-3xl bg-white shadow-sm ring-1 ring-ink/5" @if ($loop->first) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-5 text-sm font-semibold [&::-webkit-details-marker]:hidden">
                {{ $faq['question'] }}
                <x-icon name="plus" class="size-4 text-sand transition group-open:rotate-45" />
            </summary>
            <p class="px-6 pb-6 text-sm leading-relaxed whitespace-pre-line text-ink/60">{{ $faq['answer'] }}</p>
        </details>
    @endforeach
</div>
