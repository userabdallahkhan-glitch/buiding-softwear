<div class="relative w-36 sm:w-56 md:w-64">
    <input
        type="search"
        wire:model.live.debounce.250ms="query"
        placeholder="{{ __('Search flats, invoices, notices...') }}"
        class="w-full rounded-lg border-gray-300 py-1.5 px-3 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
    />

    @if (strlen(trim($query)) >= 2)
        <div class="absolute left-0 right-0 z-50 mt-1 rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
            @forelse ($results as $res)
                <a
                    href="{{ $res['url'] }}"
                    wire:navigate
                    class="flex items-center justify-between px-3 py-2 text-xs hover:bg-indigo-50"
                >
                    <span class="truncate font-medium text-gray-900">{{ $res['label'] }}</span>
                    <span class="ml-2 shrink-0 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-600">{{ $res['type'] }}</span>
                </a>
            @empty
                <p class="px-3 py-2 text-xs text-gray-500">{{ __('No matching records.') }}</p>
            @endforelse
        </div>
    @endif
</div>
