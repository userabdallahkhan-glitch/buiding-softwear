<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Income & Expense') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- Action Bar & Exports -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                @if ($canManage)
                    <button type="button" wire:click="$toggle('showEntryForm')" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                        + {{ __('Add Income / Expense') }}
                    </button>
                    <button type="button" wire:click="$toggle('showVendorForm')" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        + {{ __('Add Vendor') }}
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('modules.finance.export.pdf', ['from' => $fromDate, 'to' => $toDate, 'type' => $typeFilter, 'head_id' => $headFilter]) }}" target="_blank" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                    {{ __('Export PDF') }}
                </a>
                <a href="{{ route('modules.finance.export.excel', ['from' => $fromDate, 'to' => $toDate, 'type' => $typeFilter, 'head_id' => $headFilter]) }}" target="_blank" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                    {{ __('Export Excel') }}
                </a>
            </div>
        </div>

        <!-- Add Transaction Form -->
        @if ($showEntryForm && $canManage)
            <form wire:submit="saveTransaction" class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Record Income / Expense') }}</h2>
                    <button type="button" wire:click="$set('showEntryForm', false)" class="text-xs text-gray-500">{{ __('Cancel') }}</button>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Type') }}</label>
                        <select wire:model.live="entryType" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            <option value="expense">{{ __('Expense') }}</option>
                            <option value="income">{{ __('Income') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Head') }}</label>
                        <select wire:model="entryHeadId" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            @foreach ($entryHeads as $h)
                                <option value="{{ $h->id }}">{{ $h->name }}</option>
                            @endforeach
                        </select>
                        @error('entryHeadId') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Vendor (Optional)') }}</label>
                        <select wire:model="entryVendorId" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            <option value="">— {{ __('None') }} —</option>
                            @foreach ($vendors as $v)
                                <option value="{{ $v->id }}">{{ $v->name }} ({{ $v->service }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Amount (₹)') }}</label>
                        <input type="number" step="0.01" wire:model="entryAmount" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        @error('entryAmount') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Date') }}</label>
                        <input type="date" wire:model="entryDate" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600">{{ __('Description') }}</label>
                        <input type="text" wire:model="entryDescription" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        @error('entryDescription') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Bill Attachment') }}</label>
                        <input type="file" wire:model="entryAttachment" class="mt-1 block w-full text-xs text-gray-600" />
                    </div>
                </div>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                    {{ __('Save Entry') }}
                </button>
            </form>
        @endif

        <!-- Add Vendor Form -->
        @if ($showVendorForm && $canManage)
            <form wire:submit="saveVendor" class="rounded-xl border border-gray-200 bg-gray-50 p-5 shadow-sm grid grid-cols-1 gap-3 sm:grid-cols-4">
                <input type="text" wire:model="vendorName" placeholder="{{ __('Vendor Name') }}" class="rounded-lg border-gray-300 text-sm" />
                <input type="text" wire:model="vendorService" placeholder="{{ __('Service (e.g. Lift AMC)') }}" class="rounded-lg border-gray-300 text-sm" />
                <input type="text" wire:model="vendorPhone" placeholder="{{ __('Phone') }}" class="rounded-lg border-gray-300 text-sm" />
                <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-800">{{ __('Save Vendor') }}</button>
            </form>
        @endif

        <!-- KPIs -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">{{ __('Total Income') }}</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600">₹{{ number_format($summary['total_income'], 2) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">{{ __('Total Expense') }}</p>
                <p class="mt-1 text-2xl font-bold text-red-600">₹{{ number_format($summary['total_expense'], 2) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">{{ __('Net Balance') }}</p>
                <p class="mt-1 text-2xl font-bold {{ $summary['net_balance'] >= 0 ? 'text-indigo-700' : 'text-red-700' }}">
                    ₹{{ number_format($summary['net_balance'], 2) }}
                </p>
            </div>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4">
            <div>
                <label class="block text-xs text-gray-500">{{ __('From') }}</label>
                <input type="date" wire:model.live="fromDate" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
            </div>
            <div>
                <label class="block text-xs text-gray-500">{{ __('To') }}</label>
                <input type="date" wire:model.live="toDate" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
            </div>
            <div>
                <label class="block text-xs text-gray-500">{{ __('Type') }}</label>
                <select wire:model.live="typeFilter" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    <option value="">{{ __('All Types') }}</option>
                    <option value="income">{{ __('Income') }}</option>
                    <option value="expense">{{ __('Expense') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500">{{ __('Head') }}</label>
                <select wire:model.live="headFilter" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    <option value="">{{ __('All Heads') }}</option>
                    @foreach ($heads as $h)
                        <option value="{{ $h->id }}">{{ $h->name }} ({{ ucfirst($h->type->value) }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Type') }}</th>
                            <th class="px-4 py-3">{{ __('Head') }}</th>
                            <th class="px-4 py-3">{{ __('Vendor') }}</th>
                            <th class="px-4 py-3">{{ __('Description') }}</th>
                            <th class="px-4 py-3">{{ __('Bill') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($transactions as $tx)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-600">{{ $tx->transaction_date->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $tx->type->value === 'income' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                        {{ __($tx->type->label()) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $tx->head?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $tx->vendor?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $tx->description }}</td>
                                <td class="px-4 py-3">
                                    @if ($tx->attachment_path)
                                        <a href="{{ asset('storage/'.$tx->attachment_path) }}" target="_blank" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('View') }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold {{ $tx->type->value === 'income' ? 'text-emerald-700' : 'text-red-700' }}">
                                    ₹{{ number_format((float) $tx->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('No transactions found in this date range.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $transactions->links() }}
            </div>
        </div>
    </div>
</div>
