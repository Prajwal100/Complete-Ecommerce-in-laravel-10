@extends('backend.layouts.master')

@section('title', 'Banners')

@section('main-content')
    <x-admin.page-header title="Banners" :subtitle="number_format($banners->total()).' '.\Illuminate\Support\Str::plural('banner', $banners->total()).' · active banners are shown as slides on the home page'">
        <x-slot:actions>
            <a href="{{ route('banner.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add banner</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$banners">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search banners">
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Banner</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($banners as $banner)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-admin.thumb :src="$banner->photo" :alt="$banner->title" size="h-12 w-20" />
                            <div class="min-w-0">
                                <a href="{{ route('banner.edit', $banner->id) }}" class="block max-w-md truncate font-medium text-stone-900 hover:underline">{{ $banner->title }}</a>
                                @php $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $banner->description)))); @endphp
                                @if ($text !== '')
                                    <span class="block max-w-md truncate text-xs text-stone-500">{{ $text }}</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td><x-admin.status :value="$banner->status" /></td>
                    <td>
                        <x-admin.actions :label="$banner->title"
                            :edit="route('banner.edit', $banner->id)"
                            :delete="route('banner.destroy', $banner->id)"
                            confirm="Delete this banner? It will disappear from the home page." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No banners yet" action="Add banner" :action-url="route('banner.create')" :colspan="3">
                    Banners are the large slides at the top of the home page.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
