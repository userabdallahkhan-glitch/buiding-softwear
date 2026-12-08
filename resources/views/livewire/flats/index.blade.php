<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Blocks & Flats') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if ($canManage)
            <div class="flex justify-end">
                <button type="button" wire:click="openCreateFlat" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                    + {{ __('Add Flat') }}
                </button>
            </div>
        @endif

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- Blocks Bar -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-gray-700">{{ __('Blocks') }}:</span>
                    @foreach ($blocks as $block)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-800">
                            {{ $block->name }} ({{ $block->flats_count }})
                            @if ($canManage && $block->flats_count === 0)
                                <button type="button" wire:click="deleteBlock({{ $block->id }})" class="text-red-500 hover:text-red-700" title="{{ __('Delete') }}">&times;</button>
                            @endif
                        </span>
                    @endforeach
                </div>

                @if ($canManage)
                    <form wire:submit="createBlock" class="flex items-center gap-2">
                        <input type="text" wire:model="newBlockName" placeholder="{{ __('New Block Name') }}" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <button type="submit" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            {{ __('Add Block') }}
                        </button>
                    </form>
                @endif
            </div>
            @error('newBlockName') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search flat no...') }}" class="rounded-lg border-gray-300 text-sm shadow-sm" />

            <select wire:model.live="blockFilter" class="rounded-lg border-gray-300 text-sm shadow-sm">
                <option value="">{{ __('All Blocks') }}</option>
                @foreach ($blocks as $block)
                    <option value="{{ $block->id }}">{{ $block->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="bhkFilter" class="rounded-lg border-gray-300 text-sm shadow-sm">
                <option value="">{{ __('All BHK Types') }}</option>
                <option value="1BHK">1BHK</option>
                <option value="2BHK">2BHK</option>
                <option value="3BHK">3BHK</option>
                <option value="4BHK">4BHK</option>
            </select>

            <select wire:model.live="statusFilter" class="rounded-lg border-gray-300 text-sm shadow-sm">
                <option value="">{{ __('All Occupancy Statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ __($status->label()) }}</option>
                @endforeach
            </select>
        </div>

        <!-- Add/Edit Flat Form -->
        @if ($showFlatForm && $canManage)
            <form wire:submit="saveFlat" class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-900">
                        {{ $editingFlatId ? __('Edit Flat') : __('Add Flat') }}
                    </h2>
                    <button type="button" wire:click="$set('showFlatForm', false)" class="text-xs text-gray-500 hover:text-gray-700">{{ __('Cancel') }}</button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">{{ __('Block') }}</label>
                        <select wire:model="block_id" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            @foreach ($blocks as $block)
                                <option value="{{ $block->id }}">{{ $block->name }}</option>
                            @endforeach
                        </select>
                        @error('block_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">{{ __('Flat Number') }}</label>
                        <input type="text" wire:model="flat_no" placeholder="A-101" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        @error('flat_no') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">{{ __('Floor') }}</label>
                        <input type="number" wire:model="floor" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        @error('floor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">{{ __('Area (sq ft)') }}</label>
                        <input type="number" wire:model="area_sqft" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        @error('area_sqft') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">{{ __('BHK Type') }}</label>
                        <select wire:model="bhk" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            <option value="1BHK">1BHK</option>
                            <option value="2BHK">2BHK</option>
                            <option value="3BHK">3BHK</option>
                            <option value="4BHK">4BHK</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">{{ __('Occupancy Status') }}</label>
                        <select wire:model="occupancy_status" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ __($status->label()) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">{{ __('Bill To') }}</label>
                        <select wire:model="bill_to" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            @foreach ($billToOptions as $opt)
                                <option value="{{ $opt->value }}">{{ __($opt->label()) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ __('Save Flat') }}
                        </button>
                    </div>
                </div>
            </form>
        @endif

        <!-- Flats Table -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Flat') }}</th>
                            <th class="px-4 py-3">{{ __('Type / Area') }}</th>
                            <th class="px-4 py-3">{{ __('Occupancy') }}</th>
                            <th class="px-4 py-3">{{ __('Owner') }}</th>
                            <th class="px-4 py-3">{{ __('Tenant') }}</th>
                            <th class="px-4 py-3">{{ __('Bill To') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($flats as $flat)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-semibold text-gray-900">
                                    <a href="{{ route('modules.flats.show', $flat) }}" wire:navigate class="text-indigo-600 hover:underline">
                                        {{ $flat->flat_no }}
                                    </a>
                                    <span class="block text-xs font-normal text-gray-500">{{ $flat->block->name }} · {{ __('Floor') }} {{ $flat->floor }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-700">
                                    {{ $flat->bhk }} <span class="text-xs text-gray-500">({{ $flat->area_sqft }} sq ft)</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                                        {{ $flat->occupancy_status->value === 'owner_occupied' ? 'bg-emerald-100 text-emerald-800' : ($flat->occupancy_status->value === 'tenant_occupied' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ __($flat->occupancy_status->label()) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-700">
                                    {{ $flat->currentOwner?->user?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-700">
                                    {{ $flat->activeTenant?->user?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-xs font-medium text-gray-600">
                                    {{ __($flat->bill_to->label()) }}
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <a href="{{ route('modules.flats.show', $flat) }}" wire:navigate class="text-xs font-semibold text-indigo-600 hover:underline">
                                        {{ __('Manage') }}
                                    </a>
                                    @if ($canManage)
                                        <button type="button" wire:click="openEditFlat({{ $flat->id }})" class="text-xs font-medium text-gray-600 hover:text-gray-900">
                                            {{ __('Edit') }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('No flats found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $flats->links() }}
            </div>
        </div>
    </div>
</div>
