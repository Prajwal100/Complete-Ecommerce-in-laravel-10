@props(['product', 'size' => 'base'])
@php
    $final = $product->finalPrice();
    $original = (float) $product->price;
    $onSale = $final < $original;
@endphp
<p {{ $attributes->class(['flex items-baseline gap-2', 'text-sm' => $size === 'sm', 'text-2xl' => $size === 'lg']) }}>
    <span @class(['font-semibold', 'text-brand-700' => $onSale, 'text-stone-900' => ! $onSale])>${{ number_format($final, 2) }}</span>
    @if ($onSale)
        <span class="text-stone-400 line-through {{ $size === 'lg' ? 'text-lg' : 'text-[0.9em]' }}"><span class="sr-only">Was </span>${{ number_format($original, 2) }}</span>
    @endif
</p>
