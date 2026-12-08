<?php

namespace App\Services\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMode;
use App\Enums\PaymentStatus;
use App\Enums\TransactionType;
use App\Models\IncomeExpenseHead;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Record an immediately approved payment (Cash, UPI, Bank Transfer, Cheque).
     */
    public function recordApprovedPayment(
        Invoice $invoice,
        float $amount,
        PaymentMode $mode,
        User $recordedBy,
        ?string $reference = null,
        ?string $paidOn = null,
        ?string $notes = null,
    ): Payment {
        return DB::transaction(function () use ($invoice, $amount, $mode, $recordedBy, $reference, $paidOn, $notes) {
            $payment = Payment::query()->create([
                'receipt_no' => $this->nextReceiptNumber(),
                'invoice_id' => $invoice->id,
                'submitted_by' => $recordedBy->id,
                'amount' => number_format($amount, 2, '.', ''),
                'mode' => $mode,
                'reference' => $reference,
                'paid_on' => $paidOn ?? now()->toDateString(),
                'status' => PaymentStatus::Approved,
                'verified_by' => $recordedBy->id,
                'verified_at' => now(),
                'notes' => $notes,
            ]);

            $this->recalculateInvoice($invoice->fresh());
            $this->postMaintenanceIncome($payment, $recordedBy);

            return $payment;
        });
    }

    /**
     * Resident submits a UPI payment screenshot for Treasurer/Admin verification.
     */
    public function submitProof(
        Invoice $invoice,
        float $amount,
        User $submittedBy,
        string $proofPath,
        ?string $reference = null,
        ?string $paidOn = null,
    ): Payment {
        return DB::transaction(function () use ($invoice, $amount, $submittedBy, $proofPath, $reference, $paidOn) {
            return Payment::query()->create([
                'invoice_id' => $invoice->id,
                'submitted_by' => $submittedBy->id,
                'amount' => number_format($amount, 2, '.', ''),
                'mode' => PaymentMode::Upi,
                'reference' => $reference,
                'proof_path' => $proofPath,
                'paid_on' => $paidOn ?? now()->toDateString(),
                'status' => PaymentStatus::PendingVerification,
            ]);
        });
    }

    /**
     * Approve a pending resident UPI payment proof and update invoice totals.
     */
    public function approvePayment(Payment $payment, User $verifier): Payment
    {
        return DB::transaction(function () use ($payment, $verifier) {
            $payment->update([
                'receipt_no' => $payment->receipt_no ?? $this->nextReceiptNumber(),
                'status' => PaymentStatus::Approved,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->recalculateInvoice($payment->invoice()->firstOrFail());
            $this->postMaintenanceIncome($payment->fresh(), $verifier);

            return $payment->fresh();
        });
    }

    /**
     * Reject a pending resident UPI payment proof (does not affect invoice due).
     */
    public function rejectPayment(Payment $payment, User $verifier, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $verifier, $reason) {
            $payment->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Create a negative reversal entry instead of deleting a financial record.
     */
    public function reversePayment(Payment $originalPayment, User $actor, string $reason): Payment
    {
        return DB::transaction(function () use ($originalPayment, $actor, $reason) {
            $reversal = Payment::query()->create([
                'receipt_no' => $this->nextReceiptNumber('REV'),
                'invoice_id' => $originalPayment->invoice_id,
                'submitted_by' => $actor->id,
                'amount' => number_format(-abs((float) $originalPayment->amount), 2, '.', ''),
                'mode' => PaymentMode::Reversal,
                'reference' => 'Reversal of '.$originalPayment->receipt_no,
                'paid_on' => now()->toDateString(),
                'status' => PaymentStatus::Approved,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'notes' => $reason,
            ]);

            $this->recalculateInvoice($originalPayment->invoice()->firstOrFail());
            $this->postMaintenanceIncome($reversal, $actor);

            return $reversal;
        });
    }

    public function recalculateInvoice(Invoice $invoice): void
    {
        $approvedSum = (float) $invoice->payments()
            ->where('status', PaymentStatus::Approved->value)
            ->sum('amount');

        $paid = max(0, round($approvedSum, 2));
        $total = (float) $invoice->total;

        if ($paid >= $total && $total > 0) {
            $status = InvoiceStatus::Paid;
        } elseif ($paid > 0) {
            $status = InvoiceStatus::Partial;
        } elseif ($invoice->due_date->isPast()) {
            $status = InvoiceStatus::Overdue;
        } else {
            $status = InvoiceStatus::Unpaid;
        }

        $invoice->update([
            'paid' => number_format($paid, 2, '.', ''),
            'status' => $status,
        ]);
    }

    protected function postMaintenanceIncome(Payment $payment, User $actor): void
    {
        if ($payment->status !== PaymentStatus::Approved) {
            return;
        }

        $head = IncomeExpenseHead::query()->firstOrCreate(
            ['type' => TransactionType::Income->value, 'name' => 'Maintenance Collection'],
            ['is_system' => true, 'is_active' => true]
        );

        $invoice = $payment->invoice()->with('flat')->first();
        $flatNo = $invoice?->flat?->flat_no ?? 'Flat';
        $prefix = $payment->mode === PaymentMode::Reversal ? 'Reversal' : 'Maintenance';

        Transaction::query()->firstOrCreate(
            ['payment_id' => $payment->id],
            [
                'head_id' => $head->id,
                'type' => TransactionType::Income,
                'amount' => $payment->amount,
                'transaction_date' => $payment->paid_on->toDateString(),
                'description' => "{$prefix} - {$flatNo} ({$payment->receipt_no})",
                'reference' => $payment->reference ?? $payment->receipt_no,
                'recorded_by' => $actor->id,
            ]
        );
    }

    protected function nextReceiptNumber(string $prefix = 'RCPT'): string
    {
        $month = now()->format('Ym');
        $seq = Payment::query()->where('receipt_no', 'like', "{$prefix}-{$month}-%")->count() + 1;

        while (Payment::query()->where('receipt_no', sprintf('%s-%s-%05d', $prefix, $month, $seq))->exists()) {
            $seq++;
        }

        return sprintf('%s-%s-%05d', $prefix, $month, $seq);
    }
}
