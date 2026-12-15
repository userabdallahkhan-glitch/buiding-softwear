<div class="relative" x-data="{ open: false }" wire:poll.15s>
    <button
        type="button"
        @click="open = !open"
        class="relative inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white p-1.5 text-gray-600 shadow-sm transition hover:bg-gray-100 hover:text-gray-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
        aria-label="{{ __('Notifications') }}"
        title="{{ __('Notifications') }}"
    >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>

        @if ($unreadCount > 0)
            <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-[1.1rem] items-center justify-center rounded-full bg-red-600 px-1 py-0.5 text-[10px] font-bold leading-none text-white">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        @click.outside="open = false"
        x-transition
        class="absolute right-0 z-50 mt-2 w-80 rounded-xl border border-gray-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900"
        style="display: none;"
    >
        <div class="flex items-center justify-between border-b border-gray-200 px-4 py-2.5 dark:border-slate-700">
            <span class="text-xs font-semibold text-gray-900 dark:text-slate-100">
                {{ __('Notifications') }} @if ($unreadCount > 0) ({{ $unreadCount }}) @endif
            </span>
            @if ($unreadCount > 0)
                <button
                    type="button"
                    wire:click="markAllAsRead"
                    class="text-[11px] font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
                >
                    {{ __('Mark all as read') }}
                </button>
            @endif
        </div>

        <div class="max-h-80 divide-y divide-gray-100 overflow-y-auto dark:divide-slate-800">
            @forelse ($notifications as $notification)
                @php
                    $formatted = $this->formatNotification($notification);
                    $isUnread = $notification->read_at === null;
                @endphp
                <div class="flex items-start justify-between gap-2 px-4 py-3 text-xs {{ $isUnread ? 'bg-indigo-50/40 dark:bg-indigo-950/30' : '' }}">
                    <a
                        href="{{ $formatted['url'] }}"
                        wire:navigate
                        wire:click="markAsRead('{{ $notification->id }}')"
                        @click="open = false"
                        class="min-w-0 flex-1 space-y-0.5"
                    >
                        <p class="font-semibold {{ $formatted['is_urgent'] ? 'text-red-700 dark:text-red-400' : 'text-gray-900 dark:text-slate-100' }}">
                            {{ $formatted['title'] }}
                        </p>
                        <p class="truncate text-gray-600 dark:text-slate-300">{{ $formatted['body'] }}</p>
                        <p class="text-[10px] text-gray-400">{{ $notification->created_at->diffForHumans() }}</p>
                    </a>

                    @if ($isUnread)
                        <button
                            type="button"
                            wire:click="markAsRead('{{ $notification->id }}')"
                            class="mt-1 shrink-0 rounded-full bg-indigo-600 p-1 text-white hover:bg-indigo-700"
                            title="{{ __('Mark as read') }}"
                        >
                            <span class="sr-only">{{ __('Mark as read') }}</span>
                            <svg class="h-2.5 w-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                            </svg>
                        </button>
                    @endif
                </div>
            @empty
                <p class="px-4 py-6 text-center text-xs text-gray-500">{{ __('No notifications yet.') }}</p>
            @endforelse
        </div>
    </div>
</div>
