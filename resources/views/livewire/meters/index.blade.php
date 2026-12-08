<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Meters & Bills') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @error('allocation')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $message }}
            </div>
        @enderror

        @if ($canManage)
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Add Meter -->
                <form wire:submit="createMeter" class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Add Meter (Common / Flat Sub-Meter)') }}</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <select wire:model="meterType" class="rounded-lg border-gray-300 text-sm">
                            @foreach ($types as $t)
                                <option value="{{ $t->value }}">{{ __($t->label()) }}</option>
                            @endforeach
                        </select>
                        <select wire:model="meterScope" class="rounded-lg border-gray-300 text-sm">
                            @foreach ($scopes as $s)
                                <option value="{{ $s->value }}">{{ __($s->label()) }}</option>
                            @endforeach
                        </select>
                        <input type="text" wire:model="meterNo" placeholder="{{ __('Meter Number (e.g. SUB-A101)') }}" class="rounded-lg border-gray-300 text-sm" />
                        <input type="text" wire:model="meterLocation" placeholder="{{ __('Location') }}" class="rounded-lg border-gray-300 text-sm" />
                    </div>
                    @error('meterNo') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <button type="submit" class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white">{{ __('Save Meter') }}</button>
                </form>

                <!-- Assign Sub-Meter to Flat -->
                <form wire:submit="assignMeter" class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Assign Sub-Meter to Flat') }}</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <select wire:model="assignMeterId" class="rounded-lg border-gray-300 text-sm">
                            <option value="">-- {{ __('Select Sub-Meter') }} --</option>
                            @foreach ($flatMeters as $m)
                                <option value="{{ $m->id }}">{{ $m->meter_no }} ({{ __($m->type->label()) }})</option>
                            @endforeach
                        </select>
                        <select wire:model="assignFlatId" class="rounded-lg border-gray-300 text-sm">
                            @foreach ($flats as $f)
                                <option value="{{ $f->id }}">{{ $f->flat_no }} ({{ $f->block->name }})</option>
                            @endforeach
                        </select>
                        <input type="date" wire:model="assignStartDate" class="rounded-lg border-gray-300 text-sm" />
                        <input type="number" step="0.01" wire:model="initialReading" placeholder="{{ __('Initial Reading') }}" class="rounded-lg border-gray-300 text-sm" />
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">{{ __('Assign Meter') }}</button>
                </form>

                <!-- Record Reading -->
                <form wire:submit="recordReading" class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Record Meter Reading') }}</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <select wire:model.live="readingMeterId" class="rounded-lg border-gray-300 text-sm">
                            @foreach ($meters as $m)
                                <option value="{{ $m->id }}">{{ $m->meter_no }} ({{ $m->activeAssignment?->flat?->flat_no ?? 'Common' }})</option>
                            @endforeach
                        </select>
                        <input type="month" wire:model="readingMonth" class="rounded-lg border-gray-300 text-sm" />
                        <input type="date" wire:model="readingDate" class="rounded-lg border-gray-300 text-sm" />
                        <input type="number" step="0.01" wire:model="previousReading" placeholder="{{ __('Previous') }}" class="rounded-lg border-gray-300 text-sm" />
                        <input type="number" step="0.01" wire:model="currentReading" placeholder="{{ __('Current') }}" class="rounded-lg border-gray-300 text-sm" />
                        <button type="submit" class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white">{{ __('Save Reading') }}</button>
                    </div>
                    @error('currentReading') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </form>

                <!-- Enter Utility Bill -->
                <form wire:submit="createUtilityBill" class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-semibold text-indigo-900">{{ __('Enter Utility Bill for Allocation') }}</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <select wire:model="billMeterId" class="rounded-lg border-gray-300 text-sm">
                            @foreach ($meters as $m)
                                <option value="{{ $m->id }}">{{ $m->meter_no }} ({{ __($m->type->label()) }})</option>
                            @endforeach
                        </select>
                        <input type="text" wire:model="billNo" placeholder="{{ __('Provider Bill No') }}" class="rounded-lg border-gray-300 text-sm" />
                        <input type="month" wire:model="billMonth" class="rounded-lg border-gray-300 text-sm" />
                        <input type="number" step="0.01" wire:model="billAmount" placeholder="{{ __('Bill Amount ₹') }}" class="rounded-lg border-gray-300 text-sm" />
                        <input type="date" wire:model="billDueDate" class="rounded-lg border-gray-300 text-sm" />
                        <select wire:model="splitMethod" class="rounded-lg border-gray-300 text-sm">
                            @foreach ($splitMethods as $sm)
                                <option value="{{ $sm->value }}">{{ __($sm->label()) }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('billNo') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('billAmount') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">{{ __('Save Utility Bill') }}</button>
                </form>
            </div>
        @endif

        <!-- Utility Bills Table -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Utility Bills & Flat Allocations') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Bill / Meter') }}</th>
                            <th class="px-4 py-3">{{ __('Month') }}</th>
                            <th class="px-4 py-3">{{ __('Split Method') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                            <th class="px-4 py-3">{{ __('Allocation') }}</th>
                            @if ($canManage)
                                <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($bills as $b)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $b->bill_no }}</div>
                                    <div class="text-xs text-gray-500">{{ $b->meter->meter_no }}</div>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $b->billing_month }}</td>
                                <td class="px-4 py-3 text-xs font-medium text-gray-700">{{ __($b->split_method->label()) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">₹{{ number_format((float) $b->amount, 2) }}</td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($b->allocated_at)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">
                                            {{ __('Pushed') }} ({{ $b->allocations->count() }} {{ __('flats') }})
                                        </span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">{{ __('Pending') }}</span>
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td class="px-4 py-3 text-right">
                                        @if (! $b->allocated_at)
                                            <button type="button" wire:click="allocateBill({{ $b->id }})" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                                {{ __('Allocate & Push to Invoices') }}
                                            </button>
                                        @else
                                            <span class="text-xs text-gray-400">{{ $b->allocated_at->format('d M Y') }}</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 6 : 5 }}" class="px-4 py-8 text-center text-gray-500">{{ __('No utility bills recorded.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
