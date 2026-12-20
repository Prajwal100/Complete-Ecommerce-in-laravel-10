@php
    $providers = collect(['google' => 'Google', 'github' => 'GitHub', 'facebook' => 'Facebook'])
        ->filter(fn ($label, $key) => filled(config("services.$key.client_id")) && filled(config("services.$key.client_secret")));
@endphp
@if ($providers->isNotEmpty())
    <div class="mt-8">
        <div class="relative text-center text-xs text-stone-500 before:absolute before:inset-x-0 before:top-1/2 before:h-px before:bg-stone-200">
            <span class="relative bg-white px-3">or continue with</span>
        </div>
        <div class="mt-5 grid gap-3 {{ [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3'][$providers->count()] ?? '' }}">
            @foreach ($providers as $key => $label)
                <a href="{{ route('login.redirect', $key) }}" class="btn-secondary">{{ $label }}</a>
            @endforeach
        </div>
    </div>
@endif
