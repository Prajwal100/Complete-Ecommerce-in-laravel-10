@php
    $admin = auth()->user();
    $unreadNotifications = $admin->unreadNotifications()->latest()->take(6)->get();
    $unreadNotificationCount = $admin->unreadNotifications()->count();
    $unreadMessages = \App\Models\Message::whereNull('read_at')->latest()->take(5)->get();
    $unreadMessageCount = \App\Models\Message::whereNull('read_at')->count();
    $menu = 'absolute right-0 z-30 mt-2 origin-top-right rounded-xl border border-stone-200 bg-white shadow-lg';
@endphp

<header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-stone-200 bg-white px-4 sm:px-6 lg:px-8">
    <button type="button" @click="nav = true" class="icon-btn -ml-1 lg:hidden" aria-label="Open menu" aria-controls="admin-nav" :aria-expanded="nav">
        <x-icon name="menu" class="size-5" />
    </button>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-stone-500">@yield('title', 'Dashboard')</p>
    </div>

    <div class="flex items-center gap-1">
        {{-- Maintenance --}}
        <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" class="btn-ghost btn-sm" :aria-expanded="open">
                <x-icon name="refresh" class="size-4" /> Tools
                <x-icon name="chevron-down" class="size-3.5" />
            </button>
            <div x-show="open" x-cloak x-transition class="{{ $menu }} w-60 p-1.5">
                <a href="{{ route('cache.clear') }}" data-method="post" class="flex flex-col rounded-lg px-3 py-2 text-sm hover:bg-stone-50">
                    <span class="font-medium text-stone-900">Clear cache</span>
                    <span class="text-xs text-stone-500">After changing settings or config</span>
                </a>
                <a href="{{ route('storage.link') }}" data-method="post" class="flex flex-col rounded-lg px-3 py-2 text-sm hover:bg-stone-50">
                    <span class="font-medium text-stone-900">Create storage link</span>
                    <span class="text-xs text-stone-500">If uploaded images don't show</span>
                </a>
            </div>
        </div>

        {{-- Notifications --}}
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" class="icon-btn relative" :aria-expanded="open"
                aria-label="Notifications{{ $unreadNotificationCount ? ', '.$unreadNotificationCount.' unread' : '' }}">
                <x-icon name="bell" class="size-5" />
                @if ($unreadNotificationCount)
                    <span class="absolute top-1 right-1 flex min-w-4 items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] leading-4 font-semibold text-white">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                @endif
            </button>
            <div x-show="open" x-cloak x-transition class="{{ $menu }} w-80">
                <p class="border-b border-stone-100 px-4 py-3 text-sm font-semibold text-stone-900">Notifications</p>
                <ul class="max-h-80 overflow-y-auto py-1">
                    @forelse ($unreadNotifications as $notification)
                        <li>
                            <a href="{{ route('admin.notification', $notification->id) }}" class="flex gap-3 px-4 py-2.5 hover:bg-stone-50">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-500"></span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-stone-900">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                    <span class="text-xs text-stone-500">{{ $notification->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-stone-500">You're all caught up.</li>
                    @endforelse
                </ul>
                <a href="{{ route('all.notification') }}" class="block border-t border-stone-100 px-4 py-2.5 text-center text-sm font-medium text-stone-700 hover:bg-stone-50">All notifications</a>
            </div>
        </div>

        {{-- Messages --}}
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" class="icon-btn relative" :aria-expanded="open"
                aria-label="Messages{{ $unreadMessageCount ? ', '.$unreadMessageCount.' unread' : '' }}">
                <x-icon name="mail" class="size-5" />
                @if ($unreadMessageCount)
                    <span class="absolute top-1 right-1 flex min-w-4 items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] leading-4 font-semibold text-white">{{ $unreadMessageCount > 9 ? '9+' : $unreadMessageCount }}</span>
                @endif
            </button>
            <div x-show="open" x-cloak x-transition class="{{ $menu }} w-80">
                <p class="border-b border-stone-100 px-4 py-3 text-sm font-semibold text-stone-900">Unread messages</p>
                <ul class="max-h-80 overflow-y-auto py-1">
                    @forelse ($unreadMessages as $message)
                        <li>
                            <a href="{{ route('message.show', $message->id) }}" class="block px-4 py-2.5 hover:bg-stone-50">
                                <span class="block truncate text-sm font-medium text-stone-900">{{ $message->subject }}</span>
                                <span class="block truncate text-xs text-stone-500">{{ $message->name }} · {{ $message->created_at?->diffForHumans() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-stone-500">No unread messages.</li>
                    @endforelse
                </ul>
                <a href="{{ route('message.index') }}" class="block border-t border-stone-100 px-4 py-2.5 text-center text-sm font-medium text-stone-700 hover:bg-stone-50">All messages</a>
            </div>
        </div>

        {{-- Account --}}
        <div class="relative ml-1" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-full p-1 pr-2 hover:bg-stone-100" :aria-expanded="open">
                @if ($admin->photo)
                    <img src="{{ $admin->photo }}" alt="" class="size-8 rounded-full object-cover">
                @else
                    <span class="flex size-8 items-center justify-center rounded-full bg-stone-900 text-sm font-semibold text-white">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                @endif
                <span class="hidden max-w-32 truncate text-sm font-medium text-stone-700 md:block">{{ $admin->name }}</span>
                <x-icon name="chevron-down" class="hidden size-3.5 text-stone-400 md:block" />
            </button>
            <div x-show="open" x-cloak x-transition class="{{ $menu }} w-56 p-1.5">
                <p class="truncate px-3 pt-1.5 pb-2 text-xs text-stone-500">{{ $admin->email }}</p>
                <a href="{{ route('admin-profile') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-stone-700 hover:bg-stone-50"><x-icon name="user" class="size-4" /> Profile</a>
                <a href="{{ route('change.password.form') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-stone-700 hover:bg-stone-50"><x-icon name="key" class="size-4" /> Change password</a>
                <a href="{{ route('settings') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-stone-700 hover:bg-stone-50"><x-icon name="cog" class="size-4" /> Settings</a>
                <div class="my-1 border-t border-stone-100"></div>
                <a href="{{ route('logout') }}" data-method="post" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-stone-700 hover:bg-stone-50"><x-icon name="logout" class="size-4" /> Sign out</a>
            </div>
        </div>
    </div>
</header>
