<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('My Flats') }}</h1>
    </x-slot>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($flats as $flat)
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-3">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">{{ $flat->flat_no }}</h2>
                        <p class="text-xs text-gray-500">{{ $flat->block->name }} · {{ $flat->bhk }} · {{ $flat->area_sqft }} sq ft</p>
                    </div>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                        {{ $flat->occupancy_status->value === 'owner_occupied' ? 'bg-emerald-100 text-emerald-800' : ($flat->occupancy_status->value === 'tenant_occupied' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ __($flat->occupancy_status->label()) }}
                    </span>
                </div>

                @if ($flat->occupancy_status->value === 'tenant_occupied')
                    <div class="rounded-lg bg-gray-50 p-3 text-xs text-gray-700 space-y-1">
                        <p><span class="font-semibold">{{ __('Tenant') }}:</span> {{ $flat->activeTenant?->user?->name ?? '—' }}</p>
                        <p><span class="font-semibold">{{ __('Bill Maintenance To') }}:</span> {{ __($flat->bill_to->label()) }}</p>
                    </div>
                @endif

                <div class="pt-1">
                    <a href="{{ route('modules.flats.show', $flat) }}" wire:navigate class="text-xs font-semibold text-indigo-600 hover:underline">
                        {{ __('View Details') }} &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">
                {{ __('No flats are currently linked to your account.') }}
            </div>
        @endforelse
    </div>
</div>
