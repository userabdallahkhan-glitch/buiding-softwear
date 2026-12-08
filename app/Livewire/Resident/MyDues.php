<?php

namespace App\Livewire\Resident;

use App\Models\Invoice;
use App\Models\Society;
use App\Services\Billing\PaymentService;
use App\Services\Billing\UpiQrService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class MyDues extends Component
{
    use WithFileUploads;

    public ?int $uploadingInvoiceId = null;

    public float $amount = 0;

    public string $reference = '';

    public string $paid_on = '';

    public $proof;

    public function openUpload(int $invoiceId): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        Gate::authorize('view', $invoice);

        $this->uploadingInvoiceId = $invoice->id;
        $this->amount = $invoice->balanceDue();
        $this->reference = '';
        $this->paid_on = now()->toDateString();
        $this->proof = null;
    }

    public function submitProof(PaymentService $paymentService): void
    {
        $validated = $this->validate([
            'uploadingInvoiceId' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference' => ['required', 'string', 'max:120'],
            'paid_on' => ['required', 'date'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $invoice = Invoice::query()->findOrFail($validated['uploadingInvoiceId']);
        Gate::authorize('view', $invoice);

        $proofPath = $this->proof->store('payments/proofs', 'public');

        $paymentService->submitProof(
            invoice: $invoice,
            amount: (float) $validated['amount'],
            submittedBy: Auth::user(),
            proofPath: $proofPath,
            reference: $validated['reference'],
            paidOn: $validated['paid_on'],
        );

        $this->reset(['uploadingInvoiceId', 'reference', 'proof']);
        session()->flash('status', __('Payment proof uploaded and sent for Treasurer verification.'));
    }

    public function render(UpiQrService $qrService)
    {
        $userId = Auth::id();

        $invoices = Invoice::query()
            ->with(['flat.block', 'items', 'payments'])
            ->where(function ($query) use ($userId) {
                $query->where('billed_to_user_id', $userId)
                    ->orWhereHas('flat.owners', function ($q) use ($userId) {
                        $q->where('user_id', $userId)->whereNull('ownership_end');
                    });
            })
            ->orderByDesc('billing_month')
            ->get();

        $qrCodes = [];
        foreach ($invoices as $invoice) {
            if ($invoice->balanceDue() > 0) {
                $qrCodes[$invoice->id] = $qrService->renderSvg($invoice);
            }
        }

        return view('livewire.resident.my-dues', [
            'invoices' => $invoices,
            'qrCodes' => $qrCodes,
            'society' => Society::current(),
        ]);
    }
}
