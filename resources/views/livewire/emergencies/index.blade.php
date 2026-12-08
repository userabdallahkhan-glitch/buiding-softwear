<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-red-700">{{ __('Emergencies') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-900">
                {{ session('status') }}
            </div>
        @endif

        <!-- One-Tap Emergency Trigger -->
        <div class="rounded-xl border border-red-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-red-800">{{ __('One-Tap Emergency Alert') }}</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <input type="text" wire:model="location" placeholder="{{ __('Location (e.g. Block B Lift #1, Basement)') }}" class="rounded-lg border-gray-300 text-sm" />
                <input type="text" wire:model="description" placeholder="{{ __('Short details (optional)') }}" class="rounded-lg border-gray-300 text-sm" />
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($emergencyTypes as $et)
                    <button
                        type="button"
                        wire:click="triggerOneTap('{{ $et->value }}')"
                        class="rounded-xl border border-red-200 bg-red-600 px-3 py-3 text-center text-xs font-bold text-white shadow-sm hover:bg-red-700"
                    >
                        {{ __($et->label()) }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Emergency Contact Directory -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-gray-900">{{ __('Emergency Contact Directory') }}</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($contacts as $c)
                    <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 p-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900">{{ $c->name }}</p>
                            <p class="text-xs uppercase text-gray-500">{{ str_replace('_', ' ', $c->type) }} @if($c->notes) · {{ $c->notes }} @endif</p>
                        </div>
                        <a href="tel:{{ $c->phone }}" class="rounded-lg bg-white px-2.5 py-1 text-xs font-bold text-indigo-700 border border-indigo-200">
                            {{ $c->phone }}
                        </a>
                    </div>
                @endforeach
            </div>

            @if ($canManage)
                <form wire:submit="addContact" class="border-t border-gray-100 pt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <input type="text" wire:model="contactName" placeholder="{{ __('Contact Name') }}" class="rounded-lg border-gray-300 text-sm" />
                    <select wire:model="contactType" class="rounded-lg border-gray-300 text-sm">
                        <option value="fire">Fire</option>
                        <option value="police">Police</option>
                        <option value="ambulance">Ambulance</option>
                        <option value="electrician">Electrician</option>
                        <option value="plumber">Plumber</option>
                        <option value="lift_vendor">Lift Vendor</option>
                        <option value="security">Security</option>
                    </select>
                    <input type="text" wire:model="contactPhone" placeholder="{{ __('Phone') }}" class="rounded-lg border-gray-300 text-sm" />
                    <button type="submit" class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white">+ {{ __('Add Contact') }}</button>
                </form>
            @endif
        </div>

        <!-- Resolve Panel -->
        @if ($resolvingIncidentId && $canManage)
            <form wire:submit="resolveIncident" class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5 space-y-3">
                <p class="text-sm font-semibold text-gray-900">{{ __('Resolve Emergency Incident') }}</p>
                <textarea wire:model="actionTaken" rows="2" placeholder="{{ __('Action taken and resolution notes...') }}" class="block w-full rounded-lg border-gray-300 text-sm"></textarea>
                @error('actionTaken') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">{{ __('Mark Resolved') }}</button>
                    <button type="button" wire:click="$set('resolvingIncidentId', null)" class="text-xs text-gray-600">{{ __('Cancel') }}</button>
                </div>
            </form>
        @endif

        <!-- Incident Log -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Incident Log') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Time') }}</th>
                            <th class="px-4 py-3">{{ __('Type / Location') }}</th>
                            <th class="px-4 py-3">{{ __('Reported By') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            @if ($canManage)
                                <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($incidents as $inc)
                            <tr>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ $inc->occurred_at->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-red-700">{{ __($inc->type->label()) }} · {{ $inc->location }}</div>
                                    <div class="text-xs text-gray-600">{{ $inc->description }}</div>
                                    @if ($inc->action_taken)
                                        <div class="mt-1 text-xs text-emerald-700">{{ __('Action') }}: {{ $inc->action_taken }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ $inc->reporter?->name }}</td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($inc->resolved_at)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">{{ __('Resolved') }}</span>
                                    @elseif ($inc->acknowledged_at)
                                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 font-semibold text-indigo-800">{{ __('Acknowledged') }}</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 font-semibold text-red-800">{{ __('Pending') }}</span>
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td class="px-4 py-3 text-right space-x-2">
                                        @if (! $inc->acknowledged_at && ! $inc->resolved_at)
                                            <button type="button" wire:click="acknowledge({{ $inc->id }})" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('Acknowledge') }}</button>
                                        @endif
                                        @if (! $inc->resolved_at)
                                            <button type="button" wire:click="openResolve({{ $inc->id }})" class="text-xs font-semibold text-emerald-700 hover:underline">{{ __('Resolve') }}</button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 5 : 4 }}" class="px-4 py-8 text-center text-gray-500">{{ __('No emergency incidents logged.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
