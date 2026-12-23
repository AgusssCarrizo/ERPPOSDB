{{-- Tarjeta para subir, ver y quitar una foto. $url = la que se ve hoy; $uploaded = si es una subida (y no la original). --}}
@props(['name', 'title', 'hint', 'url', 'uploaded' => false])

<section class="card" x-data="imagePicker(@js($url))">
    <header class="card-header">
        <h2 class="font-medium">{{ $title }}</h2>
        <p class="text-sm text-zinc-500">{{ $hint }}</p>
    </header>
    <div class="p-5" x-data="{ removeImage: false }">
        <label for="{{ $name }}" @class([
            'relative flex aspect-video cursor-pointer flex-col items-center justify-center overflow-hidden rounded-lg border-2 border-dashed bg-zinc-50 text-center transition hover:border-indigo-400',
            'border-rose-400' => $errors->has($name),
            'border-zinc-300' => ! $errors->has($name),
        ])>
            <template x-if="preview && !removeImage">
                <img :src="preview" alt="Vista previa" class="absolute inset-0 size-full object-cover">
            </template>
            <template x-if="!preview || removeImage">
                <span class="flex flex-col items-center px-4 text-zinc-500">
                    <x-icon name="photo" class="size-10 text-zinc-400" />
                    <span class="mt-2 text-sm font-medium text-indigo-600">Subir foto</span>
                    <span class="text-xs">PNG o JPG, hasta 4 MB</span>
                </span>
            </template>
        </label>
        <input type="file" id="{{ $name }}" name="{{ $name }}" accept="image/*" class="sr-only" @change="pick($event); removeImage = false">

        @if ($uploaded)
            <label class="mt-3 flex items-center gap-2 text-xs text-zinc-600">
                <input type="hidden" name="remove_{{ $name }}" value="0">
                <input type="checkbox" name="remove_{{ $name }}" value="1" x-model="removeImage" class="rounded border-zinc-300">
                Quitar la foto (vuelve la original)
            </label>
        @endif

        @error($name)
            <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</section>
