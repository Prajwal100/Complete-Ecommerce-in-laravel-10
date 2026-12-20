{{-- One level of blog comments; calls itself for replies. Expects $comments and $depth (replies allowed while depth > 1). --}}
@php $dep = $depth - 1; @endphp
@foreach ($comments as $comment)
    @php
        $name = $comment->user_info?->name ?? 'Former customer';
        $photo = $comment->user_info?->photo;
        $replies = $comment->replies;
    @endphp
    <li @class(['py-6' => $comment->parent_id === null, 'pt-6' => $comment->parent_id !== null]) id="comment-{{ $comment->id }}">
        <div class="flex gap-4">
            @if ($photo)
                <img src="{{ $photo }}" alt="" loading="lazy" class="size-10 shrink-0 rounded-full bg-stone-100 object-cover">
            @else
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-stone-200 text-sm font-semibold text-stone-600" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($name, 0, 1)) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-baseline gap-x-2 text-sm">
                    <span class="font-medium text-stone-900">{{ $name }}</span>
                    <time datetime="{{ $comment->created_at?->toIso8601String() }}" class="text-xs text-stone-500">{{ $comment->created_at?->format('M j, Y \a\t g:i a') }}</time>
                </p>
                <p class="mt-1.5 text-sm leading-6 whitespace-pre-line text-stone-700">{{ $comment->comment }}</p>
                @auth
                    @if ($dep > 0)
                        <button type="button"
                            @click="replyTo = {{ $comment->id }}; replyName = @js($name); $nextTick(() => { document.getElementById('comment-form').scrollIntoView({ behavior: 'smooth', block: 'center' }); $refs.comment.focus({ preventScroll: true }) })"
                            class="mt-2 inline-flex items-center gap-1.5 rounded-full text-xs font-medium text-stone-500 hover:text-stone-900"
                            aria-controls="comment-form">
                            <x-icon name="reply" class="size-3.5" />Reply<span class="sr-only"> to {{ $name }}</span>
                        </button>
                    @endif
                @endauth

                @if ($replies->isNotEmpty())
                    <ul class="mt-2 border-l border-stone-200 pl-4 sm:pl-6" role="list">
                        @include('frontend.pages.comment', ['comments' => $replies, 'depth' => $dep])
                    </ul>
                @endif
            </div>
        </div>
    </li>
@endforeach
