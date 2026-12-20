@extends('backend.layouts.master')

@section('title', 'Reviews')

@section('main-content')
    <x-admin.page-header title="Reviews" :subtitle="number_format($reviews->total()).' '.\Illuminate\Support\Str::plural('review', $reviews->total())" />

    <x-admin.table :paginator="$reviews">
        <x-slot:toolbar>
            <x-admin.search placeholder="Review, product or customer">
                <x-admin.filter name="rating" label="Any rating" :options="[5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star']" />
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Product</th>
                <th>Review</th>
                <th>Rating</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reviews as $review)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-admin.thumb :src="$review->product?->photo" :alt="$review->product?->title ?? ''" />
                            <div class="min-w-0">
                                <span class="block max-w-56 truncate font-medium text-stone-900">{{ $review->product?->title ?? 'Deleted product' }}</span>
                                <span class="text-xs text-stone-500">{{ $review->user_info?->name ?? 'Deleted account' }} · {{ $review->created_at?->format('M j, Y') }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="max-w-md">
                        @if (filled($review->review))
                            <p class="line-clamp-2 text-stone-600">{{ $review->review }}</p>
                        @else
                            <span class="text-stone-400">No text</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">
                        <span class="flex items-center gap-0.5" role="img" aria-label="{{ (int) $review->rate }} out of 5 stars">
                            @for ($i = 1; $i <= 5; $i++)
                                <x-icon name="star" @class(['size-4', 'fill-amber-400 text-amber-400' => $review->rate >= $i, 'text-stone-300' => $review->rate < $i]) />
                            @endfor
                        </span>
                    </td>
                    <td><x-admin.status :value="$review->status" /></td>
                    <td>
                        <x-admin.actions label="review"
                            :show="$review->product ? route('product-detail', $review->product->slug) : null"
                            :edit="route('review.edit', $review->id)"
                            :delete="route('review.destroy', $review->id)"
                            confirm="Delete this review? This cannot be undone." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No reviews yet" :colspan="5">Reviews appear here when customers rate a product.</x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
