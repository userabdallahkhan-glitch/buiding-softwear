<aside class="flex h-full w-64 flex-col border-r border-gray-200 bg-white">
    <div class="flex h-16 items-center gap-3 border-b border-gray-200 px-5">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">
            {{ strtoupper(substr($society?->name ?? 'SM', 0, 2)) }}
        </div>
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-gray-900">
                {{ $society?->name ?? __('Society Manager') }}
            </p>
            <p class="truncate text-xs text-gray-500">
                {{ $society?->reg_no ?? __('Society Portal') }}
            </p>
        </div>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($menuItems as $item)
            @php
                $isActive = request()->routeIs($item['active']);
            @endphp
            <a
                href="{{ route($item['route']) }}"
                wire:navigate
                class="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition {{ $isActive ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}"
            >
                <span class="truncate">{{ $item['label'] }}</span>
                @if ($item['badge'])
                    <span class="ml-2 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-500">
                        {{ $item['badge'] }}
                    </span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="border-t border-gray-200 p-4">
        <p class="text-xs font-medium text-gray-500">{{ __('Active Roles') }}</p>
        <div class="mt-1.5 flex flex-wrap gap-1">
            @foreach (auth()->user()->getRoleNames() as $role)
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">
                    {{ __($role) }}
                </span>
            @endforeach
        </div>
    </div>
</aside>
