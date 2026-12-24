{{-- Formulario compartido por create y edit. Variables: $customer --}}
@php $selectedOrigin = old('origin', $customer->origin?->value); @endphp

<section class="card" x-data="{ origin: @js($selectedOrigin) }">
    <div class="grid gap-5 p-5 sm:grid-cols-2">
        <x-form.field label="Nombre" for="name" required class="sm:col-span-2">
            <input type="text" id="name" name="name" value="{{ old('name', $customer->name) }}" class="form-input" required autofocus>
        </x-form.field>

        <x-form.field label="¿De dónde es?" for="origin" required class="sm:col-span-2">
            <div class="grid grid-cols-2 gap-3">
                @foreach (\App\Enums\CustomerOrigin::cases() as $origin)
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 text-sm font-medium transition"
                           :class="origin === '{{ $origin->value }}' ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-zinc-300 text-zinc-700 hover:bg-zinc-50'">
                        <input type="radio" name="origin" value="{{ $origin->value }}" x-model="origin" class="accent-indigo-600" @checked($selectedOrigin === $origin->value) required>
                        <x-icon :name="$origin->icon()" /> {{ $origin->label() }}
                    </label>
                @endforeach
            </div>
        </x-form.field>

        <x-form.field label="Instagram" for="instagram">
            <div class="relative">
                <span class="input-prefix">@</span>
                <input type="text" id="instagram" name="instagram" value="{{ old('instagram', $customer->instagram) }}" class="form-input pl-8" placeholder="usuario" autocapitalize="none">
            </div>
        </x-form.field>

        <x-form.field label="Teléfono / WhatsApp" for="phone">
            <input type="tel" id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" class="form-input">
        </x-form.field>

        <x-form.field label="DNI o CUIT" for="document">
            <input type="text" id="document" name="document" value="{{ old('document', $customer->document) }}" maxlength="20" class="form-input">
        </x-form.field>

        <x-form.field label="Email" for="email">
            <input type="email" id="email" name="email" value="{{ old('email', $customer->email) }}" class="form-input">
        </x-form.field>

        <x-form.field label="Dirección" for="address" class="sm:col-span-2">
            <input type="text" id="address" name="address" value="{{ old('address', $customer->address) }}" class="form-input">
        </x-form.field>

        <x-form.field label="Notas" for="notes" hint="Gustos, fechas importantes, cómo quedaron en pagar, etc." class="sm:col-span-2">
            <textarea id="notes" name="notes" rows="3" class="form-input">{{ old('notes', $customer->notes) }}</textarea>
        </x-form.field>
    </div>
</section>
