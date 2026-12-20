@foreach (['success' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'error' => 'border-red-200 bg-red-50 text-red-900'] as $type => $classes)
    @if (session($type))
        <div x-data="{ show: true }" x-show="show" x-transition.opacity role="{{ $type === 'error' ? 'alert' : 'status' }}"
            class="mb-6 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $classes }}">
            <x-icon :name="$type === 'error' ? 'x' : 'check'" class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ session($type) }}</p>
            <button type="button" @click="show = false" class="-m-1 rounded p-1 opacity-60 hover:opacity-100" aria-label="Dismiss">
                <x-icon name="x" class="size-4" />
            </button>
        </div>
    @endif
@endforeach
