<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Payment Verification') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($rejectingPaymentId)
            <form wire:submit="reject" class="rounded-xl border border-red-200 bg-red-50/40 p-4 space-y-3">
                <p class="text-sm font-semibold text-red-900">{{ __('Reject Payment Proof') }}</p>
                <input type="text" wire:model="rejectionReason" placeholder="{{ __('Reason for rejection (e.g., UTR mismatch)...') }}" class="block w-full rounded-lg border-gray-300 text-sm" />
                @error('rejectionReason') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">{{ __('Confirm Reject') }}</button>
                    <button type="button" wire:click="$set('rejectingPaymentId', null)" class="text-xs text-gray-600">{{ __('Cancel') }}</button>
                </div>
            </form>
        @endif

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Flat / Invoice') }}</th>
                            <th class="px-4 py-3">{{ __('Submitted By') }}</th>
                            <th class="px-4 py-3">{{ __('Reference / Date') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                            <th class="px-4 py-3">{{ __('Screenshot') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($pendingPayments as $payment)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $payment->invoice->flat->flat_no }}</div>
                                    <div class="text-xs text-gray-500">{{ $payment->invoice->invoice_no }}</div>
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ $payment->submitter?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <div>UTR: {{ $payment->reference ?? '—' }}</div>
                                    <div>{{ $payment->paid_on->format('d M Y') }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">₹{{ number_format((float) $payment->amount, 2) }}</td>
                                <td class="px-4 py-3">
                                    @if ($payment->proof_path)
                                        <a href="{{ asset('storage/'.$payment->proof_path) }}" target="_blank" class="text-xs font-semibold text-indigo-600 hover:underline">
                                            {{ __('View Proof') }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <button type="button" wire:click="approve({{ $payment->id }})" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                        {{ __('Approve') }}
                                    </button>
                                    <button type="button" wire:click="openReject({{ $payment->id }})" class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                        {{ __('Reject') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">{{ __('No pending UPI payment proofs.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $pendingPayments->links() }}
            </div>
        </div>
    </div>
</div>
