@props(['icon' => 'bag', 'title', 'action' => null, 'actionUrl' => null])
<div {{ $attributes->class('mx-auto max-w-md py-16 text-center') }}>
    <div class="mx-auto grid size-16 place-items-center rounded-full bg-stone-100 text-stone-400">
        <x-icon :name="$icon" class="size-7" />
    </div>
    <h2 class="mt-5 text-lg font-semibold text-stone-900">{{ $title }}</h2>
    @if (trim($slot))
        <p class="mt-2 text-sm text-stone-600">{{ $slot }}</p>
    @endif
    @if ($action && $actionUrl)
        <a href="{{ $actionUrl }}" class="btn-primary mt-6">{{ $action }}</a>
    @endif
</div>
