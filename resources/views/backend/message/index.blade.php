@extends('backend.layouts.master')

@section('title', 'Messages')

@section('main-content')
    <x-admin.page-header title="Messages" :subtitle="number_format($messages->total()).' '.\Illuminate\Support\Str::plural('message', $messages->total()).' from the contact form'" />

    <x-admin.table :paginator="$messages">
        <x-slot:toolbar>
            <x-admin.search placeholder="Name, email or subject">
                <x-admin.filter name="read" label="Read and unread" :options="['unread' => 'Unread', 'read' => 'Read']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>From</th>
                <th>Subject</th>
                <th>Received</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($messages as $message)
                @php $unread = is_null($message->read_at); @endphp
                <tr @class(['bg-brand-50/40' => $unread])>
                    <td>
                        <div class="flex items-center gap-3">
                            <span @class(['size-2 shrink-0 rounded-full', 'bg-brand-500' => $unread, 'bg-transparent' => ! $unread])>
                                <span class="sr-only">{{ $unread ? 'Unread' : 'Read' }}</span>
                            </span>
                            <div class="min-w-0">
                                <a href="{{ route('message.show', $message->id) }}" @class(['block max-w-56 truncate hover:underline', 'font-semibold text-stone-900' => $unread, 'text-stone-700' => ! $unread])>{{ $message->name }}</a>
                                <span class="block max-w-56 truncate text-xs text-stone-500">{{ $message->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="max-w-md">
                        <span @class(['block truncate', 'font-semibold text-stone-900' => $unread])>{{ $message->subject }}</span>
                        <span class="block truncate text-xs text-stone-500">{{ \Illuminate\Support\Str::limit($message->message, 90) }}</span>
                    </td>
                    <td class="whitespace-nowrap text-stone-500">
                        <time datetime="{{ $message->created_at?->toIso8601String() }}" title="{{ $message->created_at?->format('F j, Y g:i a') }}">{{ $message->created_at?->format('M j, Y') }}</time>
                    </td>
                    <td>
                        <x-admin.actions :label="'message from '.$message->name"
                            :show="route('message.show', $message->id)"
                            :delete="route('message.destroy', $message->id)"
                            confirm="Delete this message? This cannot be undone." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No messages yet" :colspan="4">Messages sent through the contact page show up here.</x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
