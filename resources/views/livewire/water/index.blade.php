<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Water Supply') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- Daily Supply Schedule -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-gray-900">{{ __('Daily Supply Schedule') }}</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($schedules as $s)
                    <div class="rounded-lg border p-4 {{ $editingScheduleId === $s->id ? 'border-indigo-500 ring-2 ring-indigo-500/30 bg-indigo-50/70' : 'border-indigo-100 bg-indigo-50/40' }}">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-bold text-indigo-900">{{ $s->slot_name }}</p>
                            @if ($canManage)
                                <div class="flex items-center gap-2 shrink-0 text-xs">
                                    <button type="button" wire:click="editSchedule({{ $s->id }})" class="font-medium text-indigo-700 hover:text-indigo-900 hover:underline">{{ __('Edit') }}</button>
                                    <button type="button" wire:click="deleteSchedule({{ $s->id }})" wire:confirm="{{ __('Delete this schedule?') }}" class="font-medium text-red-600 hover:text-red-800 hover:underline">{{ __('Delete') }}</button>
                                </div>
                            @endif
                        </div>
                        <p class="mt-1 text-xs font-medium text-indigo-700">{{ __($s->source->label()) }} · {{ $s->start_time }} – {{ $s->end_time }}</p>
                        @if ($s->notes)
                            <p class="mt-1 text-xs text-gray-600">{{ $s->notes }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($canManage)
                <form wire:submit="saveSchedule" class="border-t border-gray-100 pt-4 space-y-2">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-6">
                        <select wire:model="scheduleSource" class="rounded-lg border-gray-300 text-sm">
                            @foreach ($sources as $src)
                                <option value="{{ $src->value }}">{{ __($src->label()) }}</option>
                            @endforeach
                        </select>
                        <input type="text" wire:model="slotName" placeholder="{{ __('Slot Name') }}" class="rounded-lg border-gray-300 text-sm" />
                        <input type="time" wire:model="startTime" class="rounded-lg border-gray-300 text-sm" />
                        <input type="time" wire:model="endTime" class="rounded-lg border-gray-300 text-sm" />
                        <label class="inline-flex items-center gap-2 text-xs text-gray-700">
                            <input type="checkbox" wire:model="notifyResidents" class="rounded border-gray-300 text-indigo-600" />
                            <span>{{ __('Notify Residents') }}</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="flex-1 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                                {{ $editingScheduleId ? __('Update Schedule') : __('Add Schedule') }}
                            </button>
                            @if ($editingScheduleId)
                                <button type="button" wire:click="cancelEditSchedule" class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                    {{ __('Cancel') }}
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="space-y-1">
                        @error('scheduleSource') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('slotName') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('startTime') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('endTime') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </form>
            @endif
        </div>

        <!-- Tank & Pump Logs + Tanker Orders (Admin / Staff) -->
        @if ($canManage)
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Tank & Pump Log -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-semibold text-gray-900">{{ __('Tank & Pump Log') }}</h2>
                    <form wire:submit="saveLog" class="space-y-2">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-[11px] font-medium text-gray-500 mb-1">{{ __('Source') }}</label>
                                <select wire:model="logSource" class="w-full rounded-lg border-gray-300 text-sm">
                                    @foreach ($sources as $src)
                                        <option value="{{ $src->value }}">{{ __($src->label()) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-500 mb-1">{{ __('Tank Name') }}</label>
                                <input type="text" wire:model="tankName" placeholder="{{ __('Tank Name') }}" class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-500 mb-1">{{ __('Level %') }}</label>
                                <input type="number" min="0" max="100" wire:model="tankLevel" placeholder="{{ __('Level %') }}" class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-500 mb-1">{{ __('Pump On') }}</label>
                                <input type="datetime-local" wire:model="pumpOn" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-gray-500 mb-1">{{ __('Pump Off') }}</label>
                                <input type="datetime-local" wire:model="pumpOff" class="w-full rounded-lg border-gray-300 text-xs" />
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="w-full rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white">{{ __('Log Pump') }}</button>
                            </div>
                        </div>
                        <div class="space-y-1">
                            @error('logSource') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('tankName') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('tankLevel') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('pumpOn') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('pumpOff') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-left font-semibold text-gray-500">
                                <tr>
                                    <th class="px-2 py-2">{{ __('Tank') }}</th>
                                    <th class="px-2 py-2">{{ __('Level') }}</th>
                                    <th class="px-2 py-2">{{ __('Pump On / Off') }}</th>
                                    <th class="px-2 py-2">{{ __('Operator') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($logs as $log)
                                    <tr>
                                        <td class="px-2 py-2 font-medium">{{ $log->tank_name }} ({{ __($log->source->label()) }})</td>
                                        <td class="px-2 py-2 whitespace-nowrap">{{ $log->tank_level }}%</td>
                                        <td class="px-2 py-2 whitespace-nowrap text-gray-600">
                                            @if ($log->pump_on || $log->pump_off)
                                                <span>{{ $log->pump_on?->format('d M, H:i') ?? '—' }}</span>
                                                <span class="mx-1">–</span>
                                                <span>{{ $log->pump_off?->format('d M, H:i') ?? '—' }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-2 py-2 text-gray-600">{{ $log->operator?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tanker Orders -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-semibold text-gray-900">{{ __('Tanker Orders (Auto-posts to Expense)') }}</h2>
                    <form wire:submit="saveTankerOrder" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <select wire:model="tankerVendorId" class="rounded-lg border-gray-300 text-sm">
                            <option value="">— {{ __('Vendor') }} —</option>
                            @foreach ($vendors as $v)
                                <option value="{{ $v->id }}">{{ $v->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" wire:model="quantityLitres" placeholder="{{ __('Litres') }}" class="rounded-lg border-gray-300 text-sm" />
                        <input type="number" step="0.01" wire:model="tankerCost" placeholder="{{ __('Cost ₹') }}" class="rounded-lg border-gray-300 text-sm" />
                        <input type="date" wire:model="orderedOn" class="rounded-lg border-gray-300 text-sm" />
                        <button type="submit" class="sm:col-span-2 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">{{ __('Record Tanker Order') }}</button>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-left font-semibold text-gray-500">
                                <tr>
                                    <th class="px-2 py-2">{{ __('Date') }}</th>
                                    <th class="px-2 py-2">{{ __('Vendor / Qty') }}</th>
                                    <th class="px-2 py-2 text-right">{{ __('Cost') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($tankers as $t)
                                    <tr>
                                        <td class="px-2 py-2">{{ $t->ordered_on->format('d M Y') }}</td>
                                        <td class="px-2 py-2">{{ $t->vendor?->name ?? 'Tanker' }} · {{ number_format($t->quantity_litres) }} L</td>
                                        <td class="px-2 py-2 text-right font-semibold">₹{{ number_format((float) $t->cost, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <!-- Resident Water Complaint Quick Form -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-gray-900">{{ __('Report Water Complaint') }}</h2>
            <form wire:submit="submitWaterComplaint" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <select wire:model="complaintType" class="rounded-lg border-gray-300 text-sm">
                    <option value="No Water">{{ __('No Water') }}</option>
                    <option value="Low Pressure">{{ __('Low Pressure') }}</option>
                    <option value="Leakage">{{ __('Leakage') }}</option>
                </select>
                <input type="text" wire:model="complaintLocation" placeholder="{{ __('Flat / Block Location') }}" class="rounded-lg border-gray-300 text-sm" />
                <input type="text" wire:model="complaintDescription" placeholder="{{ __('Details...') }}" class="rounded-lg border-gray-300 text-sm" />
                <button type="submit" class="rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-700">{{ __('Submit Complaint') }}</button>
            </form>
            @error('complaintLocation') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @error('complaintDescription') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
