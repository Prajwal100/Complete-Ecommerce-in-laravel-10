{{-- Coloured badge for a status value (active, inactive, new, process, delivered, cancel, paid, unpaid, ...). --}}
@props(['value', 'label' => null])

@php
    $value = (string) $value;
    $colors = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'yes' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'new' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'process' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'unpaid' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'cancel' => 'bg-red-50 text-red-700 ring-red-600/20',
        'inactive' => 'bg-stone-100 text-stone-600 ring-stone-500/20',
    ];
    $labels = ['process' => 'Processing', 'cancel' => 'Cancelled'];
@endphp

<span {{ $attributes->merge(['class' => 'badge ring-1 ring-inset '.($colors[strtolower($value)] ?? 'bg-stone-100 text-stone-600 ring-stone-500/20')]) }}>
    {{ $label ?? ($labels[strtolower($value)] ?? ucfirst($value)) }}
</span>
