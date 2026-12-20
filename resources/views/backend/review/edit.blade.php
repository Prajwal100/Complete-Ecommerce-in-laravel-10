@extends('backend.layouts.master')

@section('title', 'Edit review')

@section('main-content')
    <x-admin.page-header title="Edit review" :subtitle="$review->product?->title" :back="route('review.index')" />

    <form method="POST" action="{{ route('review.update', $review->id) }}" class="grid max-w-3xl gap-6">
        @csrf
        @method('PATCH')
        <x-admin.form-section>
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-stone-500">Customer</dt>
                    <dd class="mt-0.5 font-medium text-stone-900">{{ $review->user_info?->name ?? 'Deleted account' }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Product</dt>
                    <dd class="mt-0.5 font-medium text-stone-900">
                        @if ($review->product)
                            <a href="{{ route('product-detail', $review->product->slug) }}" target="_blank" rel="noopener" class="hover:underline">{{ $review->product->title }}</a>
                        @else
                            Deleted product
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-stone-500">Rating</dt>
                    <dd class="mt-1 flex items-center gap-0.5" role="img" aria-label="{{ (int) $review->rate }} out of 5 stars">
                        @for ($i = 1; $i <= 5; $i++)
                            <x-icon name="star" @class(['size-4', 'fill-amber-400 text-amber-400' => $review->rate >= $i, 'text-stone-300' => $review->rate < $i]) />
                        @endfor
                    </dd>
                </div>
            </dl>
            <x-admin.textarea name="review" label="Review" :value="$review->review" rows="6" maxlength="2000" />
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — shown on the product page', 'inactive' => 'Inactive — hidden']" :value="$review->status" required />
        </x-admin.form-section>
        <x-admin.form-actions :cancel="route('review.index')" submit="Save changes" />
    </form>
@endsection
