<div class="inline-flex items-center rounded-lg border border-gray-200 bg-white p-0.5 shadow-sm">
    @foreach ($locales as $locale)
        <button
            type="button"
            wire:click="switchLocale('{{ $locale->value }}')"
            class="px-2.5 py-1 text-xs font-medium rounded-md transition {{ $currentLocale === $locale->value ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}"
            title="{{ $locale->label() }}"
        >
            {{ $locale->shortLabel() }}
        </button>
    @endforeach
</div>
