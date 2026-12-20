@extends('backend.layouts.master')

@section('title', 'Users')

@section('main-content')
    <x-admin.page-header title="Users" :subtitle="number_format($users->total()).' '.\Illuminate\Support\Str::plural('user', $users->total())">
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add user</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$users">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search name or email">
                <x-admin.filter name="role" label="Any role" :options="['admin' => 'Admins', 'user' => 'Customers']" />
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>User</th>
                <th>Role</th>
                <th>Joined</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-admin.thumb :src="$user->photo" :alt="$user->name" size="size-9" round />
                            <div class="min-w-0">
                                <a href="{{ route('users.edit', $user->id) }}" class="block max-w-xs truncate font-medium text-stone-900 hover:underline">{{ $user->name }}</a>
                                <span class="block max-w-xs truncate text-xs text-stone-500">{{ $user->email }}</span>
                            </div>
                            @if ($user->id === auth()->id())
                                <span class="badge bg-stone-100 text-stone-600">You</span>
                            @endif
                        </div>
                    </td>
                    <td class="whitespace-nowrap">
                        @if ($user->role === 'admin')
                            <span class="inline-flex items-center gap-1.5 font-medium text-stone-900"><x-icon name="key" class="size-4 text-stone-500" /> Admin</span>
                        @else
                            Customer
                        @endif
                    </td>
                    <td class="whitespace-nowrap">
                        @if ($user->created_at)
                            <time datetime="{{ $user->created_at->toIso8601String() }}" title="{{ $user->created_at->format('M j, Y g:i a') }}">{{ $user->created_at->format('M j, Y') }}</time>
                        @else
                            <span class="text-stone-400">—</span>
                        @endif
                    </td>
                    <td><x-admin.status :value="$user->status" /></td>
                    <td>
                        <x-admin.actions :label="$user->name"
                            :edit="route('users.edit', $user->id)"
                            :delete="$user->id === auth()->id() ? null : route('users.destroy', $user->id)"
                            confirm="Delete this user? Their account is removed and they can no longer sign in." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No users yet" action="Add user" :action-url="route('users.create')" :colspan="5" />
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
