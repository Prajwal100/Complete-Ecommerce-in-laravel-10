@extends('frontend.layouts.master')

@php
    // The form is sent with fetch so errors show inline; without JavaScript it posts normally.
    $fields = [
        'name' => ['label' => 'Your name', 'type' => 'text', 'autocomplete' => 'name', 'value' => auth()->user()?->name],
        'email' => ['label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'value' => auth()->user()?->email],
        'phone' => ['label' => 'Phone', 'type' => 'tel', 'autocomplete' => 'tel', 'value' => null],
        'subject' => ['label' => 'Subject', 'type' => 'text', 'autocomplete' => 'off', 'value' => null],
    ];
    $phoneHref = $shopSettings?->phone ? preg_replace('/[^0-9+]/', '', $shopSettings->phone) : null;
@endphp

@section('title', 'Contact us | '.config('app.name'))

@section('meta')
    <meta name="description" content="Get in touch with {{ config('app.name') }}.">
@endsection

@section('main-content')
    <x-shop.page-header title="Contact us" :crumbs="['Contact' => null]" subtitle="Questions about an order or a product? Send us a message." />

    <div class="container-shop py-12 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-[1fr_20rem] lg:gap-16">
            {{-- Form --}}
            <section aria-labelledby="contact-form-title">
                <h2 id="contact-form-title" class="text-lg font-semibold text-stone-900">Write us a message</h2>

                    <form x-data="contactForm(@js($errors->toArray()))" @submit.prevent="submit($event)"
                        action="{{ route('contact.store') }}" method="POST" class="mt-6 grid gap-5 sm:grid-cols-2" novalidate>
                        @csrf

                        <div x-show="sent" x-cloak class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 sm:col-span-2" role="status">
                            <x-icon name="check" class="mt-0.5 size-4 shrink-0" />
                            <p>Thanks, your message has been sent.</p>
                        </div>
                        <p x-show="failed" x-cloak x-text="failed" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 sm:col-span-2" role="alert"></p>

                        @foreach ($fields as $field => $opt)
                            <div>
                                <label for="contact-{{ $field }}" class="label">{{ $opt['label'] }}</label>
                                <input id="contact-{{ $field }}" name="{{ $field }}" type="{{ $opt['type'] }}" value="{{ old($field, $opt['value']) }}"
                                    autocomplete="{{ $opt['autocomplete'] }}" required
                                    @if ($field === 'phone') inputmode="numeric" @endif
                                    @if ($field === 'name') minlength="2" @endif
                                    class="input" aria-describedby="contact-{{ $field }}-error{{ isset($opt['hint']) ? ' contact-'.$field.'-hint' : '' }}"
                                    :aria-invalid="error('{{ $field }}') ? 'true' : 'false'">
                                @isset($opt['hint'])
                                    <p id="contact-{{ $field }}-hint" class="mt-1.5 text-xs text-stone-500">{{ $opt['hint'] }}</p>
                                @endisset
                                <p id="contact-{{ $field }}-error" class="input-error" x-show="error('{{ $field }}')" x-text="error('{{ $field }}')" @unless ($errors->has($field)) x-cloak @endunless>{{ $errors->first($field) }}</p>
                            </div>
                        @endforeach

                        <div class="sm:col-span-2">
                            <label for="contact-message" class="label">Message</label>
                            <textarea id="contact-message" name="message" rows="6" required minlength="20" maxlength="2000" class="input"
                                aria-describedby="contact-message-hint contact-message-error" :aria-invalid="error('message') ? 'true' : 'false'">{{ old('message') }}</textarea>
                            <p id="contact-message-hint" class="mt-1.5 text-xs text-stone-500">At least 20 characters.</p>
                            <p id="contact-message-error" class="input-error" x-show="error('message')" x-text="error('message')" @unless ($errors->has('message')) x-cloak @endunless>{{ $errors->first('message') }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-primary btn-lg" :disabled="sending">
                                <x-icon name="mail" class="size-4" />
                                <span x-text="sending ? 'Sending…' : 'Send message'">Send message</span>
                            </button>
                        </div>
                    </form>
            </section>

            {{-- Shop details --}}
            @if ($shopSettings?->phone || $shopSettings?->email || $shopSettings?->address)
                <aside aria-labelledby="contact-details-title" class="card h-fit p-6">
                    <h2 id="contact-details-title" class="text-lg font-semibold text-stone-900">Other ways to reach us</h2>
                    <dl class="mt-6 space-y-6 text-sm">
                        @if ($shopSettings->phone)
                            <div class="flex gap-4">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-stone-100 text-stone-600"><x-icon name="phone" class="size-5" /></span>
                                <div>
                                    <dt class="font-medium text-stone-900">Phone</dt>
                                    <dd class="mt-0.5 text-stone-600"><a href="tel:{{ $phoneHref }}" class="hover:text-stone-900">{{ $shopSettings->phone }}</a></dd>
                                </div>
                            </div>
                        @endif
                        @if ($shopSettings->email)
                            <div class="flex gap-4">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-stone-100 text-stone-600"><x-icon name="mail" class="size-5" /></span>
                                <div class="min-w-0">
                                    <dt class="font-medium text-stone-900">Email</dt>
                                    <dd class="mt-0.5 break-words text-stone-600"><a href="mailto:{{ $shopSettings->email }}" class="hover:text-stone-900">{{ $shopSettings->email }}</a></dd>
                                </div>
                            </div>
                        @endif
                        @if ($shopSettings->address)
                            <div class="flex gap-4">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-stone-100 text-stone-600"><x-icon name="map-pin" class="size-5" /></span>
                                <div>
                                    <dt class="font-medium text-stone-900">Address</dt>
                                    <dd class="mt-0.5 text-stone-600"><address class="not-italic">{{ $shopSettings->address }}</address></dd>
                                </div>
                            </div>
                        @endif
                    </dl>
                </aside>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('contactForm', (initialErrors = {}) => ({
                sending: false,
                sent: false,
                failed: '',
                errors: Array.isArray(initialErrors) ? {} : initialErrors,
                error(field) {
                    return this.errors[field]?.[0] ?? '';
                },
                async submit(event) {
                    const form = event.target;
                    this.sending = true;
                    this.sent = false;
                    this.failed = '';
                    this.errors = {};
                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (response.status === 422) {
                            this.errors = (await response.json()).errors ?? {};
                            this.$nextTick(() => form.querySelector('[aria-invalid="true"]')?.focus());
                        } else if (response.ok) {
                            this.sent = true;
                            form.querySelector('[name="phone"]').value = '';
                            form.querySelector('[name="subject"]').value = '';
                            form.querySelector('[name="message"]').value = '';
                        } else if (response.status === 429) {
                            this.failed = 'Too many messages in a short time. Please wait a minute and try again.';
                        } else if (response.status === 419) {
                            this.failed = 'Your session has expired. Please reload the page and try again.';
                        } else {
                            this.failed = 'Sorry, your message could not be sent. Please try again later.';
                        }
                    } catch {
                        this.failed = 'Sorry, your message could not be sent. Check your connection and try again.';
                    } finally {
                        this.sending = false;
                    }
                },
            }));
        });
    </script>
@endpush
