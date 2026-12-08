<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('My Requests') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form wire:submit="submit" class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-4">
            <h2 class="text-sm font-semibold text-gray-900">{{ __('Raise Common Area Work Request') }}</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <select wire:model="category" class="rounded-lg border-gray-300 text-sm">
                    @foreach ($categories as $cat)
                        @if ($cat->value !== 'emergency')
                            <option value="{{ $cat->value }}">{{ __($cat->label()) }}</option>
                        @endif
                    @endforeach
                </select>
                <input type="text" wire:model="location" placeholder="{{ __('Location (e.g. Block A Staircase)') }}" class="rounded-lg border-gray-300 text-sm" />
                <select wire:model="priority" class="rounded-lg border-gray-300 text-sm">
                    @foreach ($priorities as $pri)
                        @if ($pri->value !== 'critical')
                            <option value="{{ $pri->value }}">{{ __($pri->label()) }}</option>
                        @endif
                    @endforeach
                </select>
                <textarea wire:model="description" rows="2" placeholder="{{ __('Describe the issue...') }}" class="sm:col-span-2 rounded-lg border-gray-300 text-sm"></textarea>
                <input type="file" wire:model="photo" accept="image/*" class="text-xs text-gray-600" />
            </div>
            @error('location') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @error('description') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">{{ __('Submit Request') }}</button>
        </form>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">{{ __('Request No') }}</th>
                        <th class="px-4 py-3">{{ __('Category / Location') }}</th>
                        <th class="px-4 py-3">{{ __('Assigned To') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($requests as $wr)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $wr->request_no }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ __($wr->category->label()) }} · {{ $wr->location }}</div>
                                <div class="text-xs text-gray-500">{{ $wr->description }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $wr->assignedUser?->name ?? $wr->assignedVendor?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs font-semibold text-indigo-700">{{ __($wr->status->label()) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-500">{{ __('No requests submitted yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
