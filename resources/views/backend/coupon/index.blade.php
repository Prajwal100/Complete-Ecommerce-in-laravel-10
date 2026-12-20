@extends('backend.layouts.master')

@section('title', 'Coupons')

@section('main-content')
    <x-admin.page-header title="Coupons" :subtitle="number_format($coupons->total()).' '.\Illuminate\Support\Str::plural('coupon', $coupons->total())">
        <x-slot:actions>
            <a href="{{ route('coupon.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add coupon</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$coupons">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search codes">
                <x-admin.filter name="type" label="Any type" :options="['fixed' => 'Fixed amount', 'percent' => 'Percentage']" />
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Code</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Used</th>
                <th>Expires</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($coupons as $coupon)
                @php
                    $expired = $coupon->expires_at && $coupon->expires_at->isPast();
                    $usedUp = $coupon->max_uses !== null && $coupon->times_used >= $coupon->max_uses;
                @endphp
                <tr>
                    <td>
                        <a href="{{ route('coupon.edit', $coupon->id) }}" class="font-mono font-medium text-stone-900 hover:underline">{{ $coupon->code }}</a>
                        <span class="block text-xs text-stone-500">{{ $coupon->type === 'percent' ? 'Percentage' : 'Fixed amount' }}</span>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        @if ($coupon->type === 'percent')
                            {{ rtrim(rtrim(number_format($coupon->value, 2), '0'), '.') }}%
                        @else
                            ${{ number_format($coupon->value, 2) }}
                        @endif
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <span @class(['text-red-600' => $usedUp])>{{ number_format($coupon->times_used ?? 0) }}</span>
                        <span class="text-stone-400">/ {{ $coupon->max_uses !== null ? number_format($coupon->max_uses) : '∞' }}</span>
                    </td>
                    <td class="whitespace-nowrap">
                        @if ($coupon->expires_at)
                            <span @class(['text-red-600' => $expired])>{{ $coupon->expires_at->format('M j, Y') }}</span>
                        @else
                            <span class="text-stone-400">Never</span>
                        @endif
                    </td>
                    <td>
                        @if ($coupon->status === 'active' && ($expired || $usedUp))
                            <x-admin.status value="cancel" :label="$expired ? 'Expired' : 'Used up'" />
                        @else
                            <x-admin.status :value="$coupon->status" />
                        @endif
                    </td>
                    <td>
                        <x-admin.actions :label="$coupon->code"
                            :edit="route('coupon.edit', $coupon->id)"
                            :delete="route('coupon.destroy', $coupon->id)"
                            confirm="Delete this coupon? Customers will no longer be able to use the code." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No coupons yet" action="Add coupon" :action-url="route('coupon.create')" :colspan="6">
                    Create a code customers can enter in their cart for a discount.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
