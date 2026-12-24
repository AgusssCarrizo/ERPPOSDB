{{-- Etiqueta de origen del cliente: redes sociales o local. --}}
@props(['origin'])

<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset', $origin->badgeClasses()]) }}>
    <x-icon :name="$origin->icon()" class="size-3.5" /> {{ $origin->label() }}
</span>
