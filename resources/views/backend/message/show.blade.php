@extends('backend.layouts.master')

@section('title', 'Message')

@section('main-content')
    <x-admin.page-header :title="$message->subject" :subtitle="'From '.$message->name" :back="route('message.index')">
        <x-slot:actions>
            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}" class="btn-primary rounded-lg"><x-icon name="reply" class="size-4" /> Reply by email</a>
            <form method="POST" action="{{ route('message.destroy', $message->id) }}" data-confirm="Delete this message? This cannot be undone.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-ghost rounded-lg text-red-600 hover:bg-red-50 hover:text-red-700"><x-icon name="trash" class="size-4" /> Delete</button>
            </form>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <article class="card p-5 sm:p-6 min-w-0 lg:col-span-2" aria-labelledby="message-subject">
            <h2 id="message-subject" class="text-base font-semibold text-stone-900">{{ $message->subject }}</h2>
            <p class="mt-1 text-sm text-stone-500">
                <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->format('F j, Y \a\t g:i a') }}</time>
            </p>
            <div class="mt-5 text-[15px] leading-7 break-words whitespace-pre-line text-stone-700">{{ $message->message }}</div>
        </article>

        <section class="card p-5" aria-labelledby="message-sender">
            <h2 id="message-sender" class="text-base font-semibold text-stone-900">Sender</h2>
            <div class="mt-4 flex items-center gap-3">
                <x-admin.thumb :src="$message->photo" :alt="$message->name" size="size-10" round />
                <span class="font-medium text-stone-900">{{ $message->name }}</span>
            </div>
            <ul class="mt-4 space-y-2 text-sm">
                <li>
                    <a href="mailto:{{ $message->email }}" class="flex items-center gap-2 break-all text-stone-700 hover:text-stone-900"><x-icon name="mail" class="size-4 shrink-0 text-stone-400" />{{ $message->email }}</a>
                </li>
                @if (filled($message->phone))
                    <li>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $message->phone) }}" class="flex items-center gap-2 text-stone-700 hover:text-stone-900"><x-icon name="phone" class="size-4 shrink-0 text-stone-400" />{{ $message->phone }}</a>
                    </li>
                @endif
            </ul>
        </section>
    </div>
@endsection
