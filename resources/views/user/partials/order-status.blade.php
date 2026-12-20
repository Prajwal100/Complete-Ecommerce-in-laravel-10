{{-- Order status pill. Pass $status (new, process, delivered or cancel). --}}
@php
    [$statusLabel, $statusClasses] = match ($status) {
        'new' => ['New', 'bg-brand-50 text-brand-700'],
        'process' => ['Processing', 'bg-amber-50 text-amber-800'],
        'delivered' => ['Delivered', 'bg-emerald-50 text-emerald-800'],
        'cancel' => ['Cancelled', 'bg-red-50 text-red-700'],
        default => [ucfirst((string) $status), 'bg-stone-100 text-stone-700'],
    };
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap {{ $statusClasses }}">{{ $statusLabel }}</span>
