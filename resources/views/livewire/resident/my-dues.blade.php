<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('My Dues') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @forelse ($invoices as $invoice)
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">
                            {{ $invoice->invoice_no }} · {{ $invoice->flat->flat_no }} ({{ $invoice->billing_month }})
                        </h2>
                        <p class="text-xs text-gray-500">{{ __('Due Date') }}: {{ $invoice->due_date->format('d M Y') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold
                            {{ $invoice->status->value === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($invoice->status->value === 'overdue' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                            {{ __($invoice->status->label()) }}
                        </span>
                        <a href="{{ route('modules.invoices.receipt', $invoice) }}" target="_blank" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            {{ __('Download PDF') }}
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="md:col-span-2 space-y-3">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($invoice->items as $item)
                                    <tr>
                                        <td class="py-1.5 text-gray-700">{{ $item->description }}</td>
                                        <td class="py-1.5 text-right font-medium text-gray-900">₹{{ number_format((float) $item->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-gray-200 font-semibold">
                                <tr>
                                    <td class="pt-2">{{ __('Total') }}</td>
                                    <td class="pt-2 text-right">₹{{ number_format((float) $invoice->total, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="text-emerald-700">{{ __('Paid') }}</td>
                                    <td class="text-right text-emerald-700">₹{{ number_format((float) $invoice->paid, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="text-indigo-700">{{ __('Balance Due') }}</td>
                                    <td class="text-right text-indigo-700">₹{{ number_format($invoice->balanceDue(), 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>

                        @if ($invoice->payments->isNotEmpty())
                            <div class="border-t border-gray-100 pt-3">
                                <p class="text-xs font-semibold text-gray-500 uppercase">{{ __('Payment Submissions') }}</p>
                                <ul class="mt-2 space-y-1 text-xs">
                                    @foreach ($invoice->payments as $p)
                                        <li class="flex items-center justify-between">
                                            <span>{{ $p->paid_on->format('d M Y') }} · {{ strtoupper($p->mode->value) }} ({{ $p->reference ?? '—' }})</span>
                                            <span>
                                                ₹{{ number_format((float) $p->amount, 2) }}
                                                <span class="ml-1 rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $p->status->value === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($p->status->value === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                                    {{ __($p->status->label()) }}
                                                </span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    @if ($invoice->balanceDue() > 0)
                        <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-4 text-center space-y-3">
                            <p class="text-xs font-semibold text-indigo-900">{{ __('Scan & Pay via UPI') }}</p>
                            @if (! empty($qrCodes[$invoice->id]))
                                <div class="mx-auto flex h-36 w-36 items-center justify-center rounded-lg bg-white p-2 shadow-sm">
                                    {!! $qrCodes[$invoice->id] !!}
                                </div>
                                <p class="text-xs text-gray-600">UPI ID: <span class="font-semibold">{{ $society?->upi_id }}</span></p>
                            @endif

                            <button type="button" wire:click="openUpload({{ $invoice->id }})" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                                {{ __('Upload Payment Proof') }}
                            </button>
                        </div>
                    @endif
                </div>

                @if ($uploadingInvoiceId === $invoice->id)
                    <form wire:submit="submitProof" class="border-t border-gray-200 pt-4 grid grid-cols-1 gap-3 sm:grid-cols-5">
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Amount (₹)') }}</label>
                            <input type="number" step="0.01" wire:model="amount" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            @error('amount') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('UPI Ref / UTR') }}</label>
                            <input type="text" wire:model="reference" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            @error('reference') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Paid On') }}</label>
                            <input type="date" wire:model="paid_on" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Screenshot / PDF') }}</label>
                            <input type="file" wire:model="proof" class="mt-1 block w-full text-xs text-gray-600" />
                            @error('proof') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-800">
                                {{ __('Submit Proof') }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">
                {{ __('No maintenance invoices found for your account.') }}
            </div>
        @endforelse
    </div>
</div>
