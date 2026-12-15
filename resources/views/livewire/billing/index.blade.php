<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Billing & Dues') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if ($canManage)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <span class="text-sm font-medium text-gray-700">{{ __('Monthly Billing Actions') }}</span>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="month" wire:model="billingMonth" class="rounded-lg border-gray-300 text-sm shadow-sm" />
                    <button type="button" wire:click="generateInvoices" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                        {{ __('Generate Invoices') }}
                    </button>
                    <button type="button" wire:click="applyLateFees" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        {{ __('Apply Late Fees') }}
                    </button>
                    <button type="button" wire:click="sendDueReminders" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        {{ __('Send Reminders') }}
                    </button>
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- KPI Summary & Ageing -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">{{ __('Total Billed') }}</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">₹{{ number_format($totalBilled, 2) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">{{ __('Collected') }}</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600">₹{{ number_format($totalCollected, 2) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">{{ __('Pending Dues') }}</p>
                <p class="mt-1 text-2xl font-bold text-amber-600">₹{{ number_format($totalPending, 2) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">{{ __('Overdue Ageing') }}</p>
                <p class="mt-1 text-xs text-gray-700">
                    0–30d: ₹{{ number_format($ageing['0_30'], 0) }} ·
                    31–60d: ₹{{ number_format($ageing['31_60'], 0) }} ·
                    61d+: ₹{{ number_format($ageing['61_plus'], 0) }}
                </p>
            </div>
        </div>

        <!-- Charge Types -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('Recurring Charge Rules (By BHK / Fixed)') }}</h2>
                @if ($canManage)
                    <button type="button" wire:click="$toggle('showChargeForm')" class="text-xs font-semibold text-indigo-600 hover:underline">
                        + {{ __('Add Charge Rule') }}
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($chargeTypes as $ct)
                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
                        <span class="font-semibold text-gray-900">{{ $ct->name }}</span>
                        <span class="text-gray-500">
                            @if ($ct->calc_type->value === 'by_bhk')
                                (1BHK: ₹{{ $ct->bhk_rates['1BHK'] ?? 0 }}, 2BHK: ₹{{ $ct->bhk_rates['2BHK'] ?? 0 }}, 3BHK: ₹{{ $ct->bhk_rates['3BHK'] ?? 0 }})
                            @else
                                (Fixed: ₹{{ number_format((float) $ct->amount, 2) }})
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>

            @if ($showChargeForm && $canManage)
                <form wire:submit="saveChargeType" class="border-t border-gray-100 pt-4 grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <input type="text" wire:model="chargeName" placeholder="{{ __('Charge Name') }}" class="rounded-lg border-gray-300 text-sm" />
                    <select wire:model.live="chargeCalcType" class="rounded-lg border-gray-300 text-sm">
                        <option value="by_bhk">{{ __('By BHK Type') }}</option>
                        <option value="fixed">{{ __('Fixed Per Flat') }}</option>
                    </select>
                    @if ($chargeCalcType === 'by_bhk')
                        <input type="number" step="0.01" wire:model="rate1Bhk" placeholder="1BHK ₹" class="rounded-lg border-gray-300 text-sm" />
                        <input type="number" step="0.01" wire:model="rate2Bhk" placeholder="2BHK ₹" class="rounded-lg border-gray-300 text-sm" />
                        <input type="number" step="0.01" wire:model="rate3Bhk" placeholder="3BHK ₹" class="rounded-lg border-gray-300 text-sm" />
                    @else
                        <input type="number" step="0.01" wire:model="chargeAmount" placeholder="{{ __('Amount ₹') }}" class="rounded-lg border-gray-300 text-sm" />
                    @endif
                    <button type="submit" class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-800">
                        {{ __('Save Rule') }}
                    </button>
                </form>
            @endif
        </div>

        <!-- Record Payment Panel -->
        @if ($payingInvoiceId && $canManage)
            <form wire:submit="recordPayment" class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Record Manual Payment') }}</h2>
                    <button type="button" wire:click="$set('payingInvoiceId', null)" class="text-xs text-gray-500 hover:text-gray-700">{{ __('Cancel') }}</button>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Amount (₹)') }}</label>
                        <input type="number" step="0.01" wire:model="paymentAmount" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        @error('paymentAmount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Mode') }}</label>
                        <select wire:model="paymentMode" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            <option value="cash">{{ __('Cash') }}</option>
                            <option value="upi">{{ __('UPI') }}</option>
                            <option value="bank_transfer">{{ __('Bank Transfer') }}</option>
                            <option value="cheque">{{ __('Cheque') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Reference / UTR') }}</label>
                        <input type="text" wire:model="paymentReference" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Paid On') }}</label>
                        <input type="date" wire:model="paymentPaidOn" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                            {{ __('Save Payment') }}
                        </button>
                    </div>
                </div>
            </form>
        @endif

        <!-- Filters -->
        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search invoice or flat...') }}" class="rounded-lg border-gray-300 text-sm" />
            <input type="month" wire:model.live="monthFilter" class="rounded-lg border-gray-300 text-sm" />
            <select wire:model.live="statusFilter" class="rounded-lg border-gray-300 text-sm">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ __($status->label()) }}</option>
                @endforeach
            </select>
        </div>

        <!-- Invoices Table -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Invoice') }}</th>
                            <th class="px-4 py-3">{{ __('Flat / Billed To') }}</th>
                            <th class="px-4 py-3">{{ __('Month') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Total') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Paid') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Due') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($invoices as $invoice)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">{{ $invoice->invoice_no }}</td>
                                <td class="px-4 py-3">
                                    <div class="whitespace-nowrap font-medium text-gray-900">{{ $invoice->flat->flat_no }} ({{ $invoice->flat->bhk }})</div>
                                    <div class="text-xs text-gray-500">{{ $invoice->billedToUser?->name ?? __('Owner') }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $invoice->billing_month }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-900">₹{{ number_format((float) $invoice->total, 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">₹{{ number_format((float) $invoice->paid, 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-gray-900">₹{{ number_format($invoice->balanceDue(), 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                                        {{ $invoice->status->value === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($invoice->status->value === 'overdue' ? 'bg-red-100 text-red-800' : ($invoice->status->value === 'partial' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800')) }}">
                                        {{ __($invoice->status->label()) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right space-x-2">
                                    @if ($canManage && $invoice->balanceDue() > 0)
                                        <button type="button" wire:click="openPaymentForm({{ $invoice->id }})" class="text-xs font-semibold text-indigo-600 hover:underline">
                                            {{ __('Record Payment') }}
                                        </button>
                                    @endif
                                    <a href="{{ route('modules.invoices.receipt', $invoice) }}" target="_blank" class="text-xs font-medium text-gray-600 hover:text-gray-900">
                                        {{ __('PDF') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('No invoices found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $invoices->links() }}
            </div>
        </div>
    </div>
</div>
