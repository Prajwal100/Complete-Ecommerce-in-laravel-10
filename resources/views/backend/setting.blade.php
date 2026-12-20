@extends('backend.layouts.master')

@section('title', 'Settings')

@section('main-content')
    <x-admin.page-header title="Settings" subtitle="Your shop's details, shown in the header, footer, About and Contact pages." />

    <form method="POST" action="{{ route('settings.update') }}" class="grid gap-6">
        @csrf

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="grid content-start gap-6 min-w-0 lg:col-span-2">
                <x-admin.form-section title="About the shop">
                    <x-admin.textarea name="short_des" label="Short description" :value="$data?->short_des" required rows="3" maxlength="500"
                        hint="One or two sentences. Used in the footer and as the description search engines show." />
                    <x-admin.textarea name="description" label="About page text" :value="$data?->description" required rows="8"
                        hint="Shown on the About page. Leave an empty line between paragraphs." />
                </x-admin.form-section>

                <x-admin.form-section title="Contact details">
                    <x-admin.input name="address" label="Address" :value="$data?->address" required maxlength="500" autocomplete="street-address" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-admin.input name="email" label="Email" type="email" :value="$data?->email" required autocomplete="email" />
                        <x-admin.input name="phone" label="Phone" type="tel" :value="$data?->phone" required maxlength="20" autocomplete="tel" />
                    </div>
                </x-admin.form-section>

                <x-admin.form-section title="Listen to this product" description="An optional button on product pages that reads the description aloud.">
                    <p class="text-sm text-stone-600">
                        The audio is made with text-to-speech from
                        <a href="https://nepvox.com/text-to-speech" target="_blank" rel="noopener" class="link">Nepvox AI</a>.
                        It stays off until you turn it on and add your own API key: <a href="https://nepvox.com/register" target="_blank" rel="noopener" class="link">create a Nepvox account</a>,
                        then go to Settings → API keys. Usage counts against your Nepvox plan; audio is cached for 7 days per product so each description is converted once.
                        See the <a href="https://nepvox.com/api-docs" target="_blank" rel="noopener" class="link">API docs</a>.
                    </p>

                    <input type="hidden" name="listen_button_enabled" value="0">
                    <x-admin.toggle name="listen_button_enabled" label="Show the “Listen to this product” button" :checked="(bool) ($data?->listen_button_enabled ?? false)" />

                    <x-admin.field name="nepvox_api_key" label="Nepvox API key">
                        <input id="nepvox_api_key" type="password" name="nepvox_api_key" value="" autocomplete="off" class="input"
                            placeholder="{{ filled($data?->nepvox_api_key) ? 'A key is saved. Leave empty to keep it.' : 'Paste your API key' }}"
                            @error('nepvox_api_key') aria-invalid="true" @enderror>
                    </x-admin.field>
                    @if (filled($data?->nepvox_api_key))
                        <label class="-mt-2 flex items-center gap-2 text-sm text-stone-600">
                            <input type="checkbox" name="remove_nepvox_api_key" value="1" class="rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                            Remove the saved key
                        </label>
                    @endif

                    <x-admin.field name="nepvox_voice_id" label="Voice" hint="">
                        <input id="nepvox_voice_id" type="text" name="nepvox_voice_id" value="{{ old('nepvox_voice_id', $data?->nepvox_voice_id) }}" class="input"
                            placeholder="e.g. en-US-AndrewNeural" aria-describedby="nepvox_voice_id-help" @error('nepvox_voice_id') aria-invalid="true" @enderror>
                        <p id="nepvox_voice_id-help" class="mt-1.5 text-xs text-stone-500">
                            The voice's <code>ShortName</code> from <a href="https://nepvox.com/api/voices" target="_blank" rel="noopener" class="link">nepvox.com/api/voices</a>
                            (add <code>?language=English</code> to filter). Pick one in your shop's language.
                        </p>
                    </x-admin.field>
                </x-admin.form-section>
            </div>

            <div class="grid content-start gap-6">
                <x-admin.form-section title="Branding">
                    <x-admin.image name="logo" label="Logo" :value="$data?->logo" required hint="Shown in the header. A dark logo on a transparent background works best." />
                    <x-admin.image name="photo" label="About page photo" :value="$data?->photo" required />
                </x-admin.form-section>

                <x-admin.form-section title="Footer credit">
                    <input type="hidden" name="show_powered_by" value="0">
                    <x-admin.toggle name="show_powered_by" label="Show “sponsored by Nepvox AI”" :checked="(bool) ($data?->show_powered_by ?? true)"
                        hint="The free template is sponsored by Nepvox AI. Turn this off to remove the small credit; nothing else changes." />
                </x-admin.form-section>
            </div>
        </div>

        <x-admin.form-actions submit="Save settings" />
    </form>
@endsection
