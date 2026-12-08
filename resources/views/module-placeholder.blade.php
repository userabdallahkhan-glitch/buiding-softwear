<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __($title) }}</h1>
    </x-slot>

    <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center">
        <p class="text-base font-medium text-gray-800">{{ __($title) }}</p>
        <p class="mt-2 text-sm text-gray-500">{{ __('Coming in upcoming phases') }} ({{ $phase }})</p>
    </div>
</x-app-layout>
