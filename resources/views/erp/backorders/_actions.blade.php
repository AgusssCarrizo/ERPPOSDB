{{-- Qué se puede hacer con un encargo pendiente. Variables: $backorder --}}
@php use App\Enums\BackorderStatus; @endphp

@if ($backorder->status === BackorderStatus::Waiting)
    <div class="flex justify-end gap-1">
        @if ($backorder->is_ready)
            @if ($url = $backorder->arrivedWhatsappUrl())
                <a href="{{ $url }}" target="_blank" rel="noopener" class="icon-btn" title="Avisarle por WhatsApp que ya llegó"><x-icon name="chat" class="size-4" /></a>
            @endif
            <a href="{{ route('pos.index', ['encargo' => $backorder->id]) }}" class="btn-primary px-3 py-1.5"><x-icon name="calculator" class="size-4" /> Vender</a>
        @endif
        <form method="POST" action="{{ route('erp.backorders.update', $backorder) }}"
              onsubmit="return confirm('¿Ya se lo entregaste? Esto no descuenta stock ni registra la venta: solo cierra el encargo.')">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ BackorderStatus::Delivered->value }}">
            <button type="submit" class="icon-btn hover:bg-emerald-50 hover:text-emerald-600" title="Marcar como entregado (sin vender)"><x-icon name="check" class="size-4" /></button>
        </form>
        <form method="POST" action="{{ route('erp.backorders.update', $backorder) }}" onsubmit="return confirm('¿Cancelar este encargo?')">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ BackorderStatus::Cancelled->value }}">
            <button type="submit" class="icon-btn hover:bg-rose-50 hover:text-rose-600" title="Cancelar encargo"><x-icon name="x" class="size-4" /></button>
        </form>
    </div>
@elseif ($backorder->sale)
    <a href="{{ route('pos.sales.show', $backorder->sale) }}" class="font-mono text-xs text-zinc-500 hover:text-indigo-600">{{ $backorder->sale->number }}</a>
@endif
