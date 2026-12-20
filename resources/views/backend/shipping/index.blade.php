@extends('backend.layouts.master')

@section('title', 'Shipping')

@section('main-content')
    <x-admin.page-header title="Shipping" :subtitle="number_format($shippings->total()).' '.\Illuminate\Support\Str::plural('shipping option', $shippings->total())">
        <x-slot:actions>
            <a href="{{ route('shipping.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add shipping option</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$shippings">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search shipping options">
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Shipping option</th>
                <th class="text-right">Price</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($shippings as $shipping)
                <tr>
                    <td>
                        <a href="{{ route('shipping.edit', $shipping->id) }}" class="font-medium text-stone-900 hover:underline">{{ $shipping->type }}</a>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        @if ((float) $shipping->price > 0)
                            ${{ number_format($shipping->price, 2) }}
                        @else
                            <span class="text-brand-700">Free</span>
                        @endif
                    </td>
                    <td><x-admin.status :value="$shipping->status" /></td>
                    <td>
                        <x-admin.actions :label="$shipping->type"
                            :edit="route('shipping.edit', $shipping->id)"
                            :delete="route('shipping.destroy', $shipping->id)"
                            confirm="Delete this shipping option? Customers will no longer be able to choose it." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No shipping options yet" action="Add shipping option" :action-url="route('shipping.create')" :colspan="4">
                    Customers pick one of these at checkout.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
