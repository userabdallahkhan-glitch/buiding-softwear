<?php

namespace App\Livewire\Billing;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Billing\PaymentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PaymentVerification extends Component
{
    use WithPagination;

    public ?int $rejectingPaymentId = null;

    public string $rejectionReason = '';

    public function approve(int $paymentId, PaymentService $paymentService): void
    {
        $payment = Payment::query()->findOrFail($paymentId);
        Gate::authorize('verify', $payment);

        $paymentService->approvePayment($payment, Auth::user());
        session()->flash('status', __('Payment approved and receipt generated.'));
    }

    public function openReject(int $paymentId): void
    {
        $this->rejectingPaymentId = $paymentId;
        $this->rejectionReason = '';
    }

    public function reject(PaymentService $paymentService): void
    {
        $validated = $this->validate([
            'rejectingPaymentId' => ['required', 'exists:payments,id'],
            'rejectionReason' => ['required', 'string', 'max:255'],
        ]);

        $payment = Payment::query()->findOrFail($validated['rejectingPaymentId']);
        Gate::authorize('verify', $payment);

        $paymentService->rejectPayment($payment, Auth::user(), $validated['rejectionReason']);
        $this->reset(['rejectingPaymentId', 'rejectionReason']);
        session()->flash('status', __('Payment proof rejected.'));
    }

    public function render()
    {
        $pendingPayments = Payment::query()
            ->with(['invoice.flat.block', 'submitter'])
            ->where('status', PaymentStatus::PendingVerification->value)
            ->orderBy('created_at')
            ->paginate(15);

        return view('livewire.billing.payment-verification', [
            'pendingPayments' => $pendingPayments,
        ]);
    }
}
