@extends('backend.layouts.master')

@section('title', 'Notifications')

@section('main-content')
    <x-admin.page-header title="Notifications" :subtitle="number_format($notifications->total()).' '.\Illuminate\Support\Str::plural('notification', $notifications->total())" />

    <x-admin.table :paginator="$notifications">
        <x-slot:toolbar>
            <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-2">
                <x-admin.filter name="read" label="Read and unread" :options="['unread' => 'Unread', 'read' => 'Read']" />
                <noscript><button type="submit" class="btn-secondary btn-sm rounded-lg py-2">Filter</button></noscript>
                @if (filled(request('read')))
                    <a href="{{ url()->current() }}" class="btn-ghost btn-sm rounded-lg py-2">Clear</a>
                @endif
            </form>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Notification</th>
                <th>Received</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($notifications as $notification)
                @php $unread = $notification->unread(); @endphp
                <tr @class(['bg-brand-50/40' => $unread])>
                    <td>
                        <div class="flex items-center gap-3">
                            <span @class(['size-2 shrink-0 rounded-full', 'bg-brand-500' => $unread, 'bg-transparent' => ! $unread])>
                                <span class="sr-only">{{ $unread ? 'Unread' : 'Read' }}</span>
                            </span>
                            <a href="{{ route('admin.notification', $notification->id) }}" @class(['hover:underline', 'font-semibold text-stone-900' => $unread, 'text-stone-700' => ! $unread])>{{ $notification->data['title'] ?? 'Notification' }}</a>
                        </div>
                    </td>
                    <td class="whitespace-nowrap text-stone-500">
                        <time datetime="{{ $notification->created_at?->toIso8601String() }}" title="{{ $notification->created_at?->format('F j, Y g:i a') }}">{{ $notification->created_at?->diffForHumans() }}</time>
                    </td>
                    <td>
                        <x-admin.actions label="notification"
                            :show="route('admin.notification', $notification->id)"
                            :delete="route('notification.delete', $notification->id)"
                            confirm="Delete this notification?" />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No notifications" :colspan="3">You'll be notified here about new orders, reviews and comments.</x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
