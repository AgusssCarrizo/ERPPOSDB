{{-- Estado del encargo; si está pendiente, avisa si ya alcanza el stock. Variables: $backorder --}}
@if ($backorder->is_ready)
    <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-medium whitespace-nowrap text-emerald-700 ring-1 ring-emerald-600/20 ring-inset">Ya hay stock</span>
@else
    <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset {{ $backorder->status->badgeClasses() }}">{{ $backorder->status->label() }}</span>
@endif
