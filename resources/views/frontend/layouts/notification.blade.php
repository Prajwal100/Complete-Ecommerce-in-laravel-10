@foreach (['success' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'error' => 'border-red-200 bg-red-50 text-red-900'] as $type => $classes)
    @if (session($type))
        <div x-data="{ open: true }" x-show="open" x-transition.opacity class="container-shop mt-4" role="{{ $type === 'error' ? 'alert' : 'status' }}">
            <div class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $classes }}">
                <p class="flex-1">{{ session($type) }}</p>
                <button type="button" @click="open = false" class="-m-1 rounded p-1 opacity-60 hover:opacity-100" aria-label="Dismiss">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
                </button>
            </div>
        </div>
    @endif
@endforeach
