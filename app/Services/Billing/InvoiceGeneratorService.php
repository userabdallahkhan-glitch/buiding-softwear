<?php

namespace App\Services\Billing;

use App\Enums\BillTo;
use App\Enums\InvoiceStatus;
use App\Models\ChargeType;
use App\Models\Flat;
use App\Models\Invoice;
use App\Models\Society;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceGeneratorService
{
    /**
     * Generate monthly maintenance invoices for all flats that do not yet have one for $billingMonth (YYYY-MM).
     */
    public function generateForMonth(string $billingMonth, ?Carbon $dueDate = null): int
    {
        $monthStart = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
        $society = Society::current();
        $graceDays = (int) ($society?->settings['grace_days'] ?? 10);
        $resolvedDueDate = $dueDate ?? $monthStart->copy()->addDays($graceDays);

        $recurringCharges = ChargeType::query()
            ->where('is_active', true)
            ->where('is_recurring', true)
            ->get();

        if ($recurringCharges->isEmpty()) {
            return 0;
        }

        $flats = Flat::query()
            ->with(['currentOwner', 'activeTenant'])
            ->whereDoesntHave('invoices', fn ($q) => $q->where('billing_month', $billingMonth))
            ->get();

        $createdCount = 0;

        DB::transaction(function () use ($flats, $recurringCharges, $billingMonth, $resolvedDueDate, &$createdCount) {
            $sequenceBase = Invoice::query()->where('billing_month', $billingMonth)->count();

            foreach ($flats as $flat) {
                $itemsPayload = [];
                $subtotal = '0.00';

                foreach ($recurringCharges as $charge) {
                    $amount = $charge->resolveAmountForFlat($flat);
                    if ((float) $amount <= 0) {
                        continue;
                    }

                    $itemsPayload[] = [
                        'charge_type_id' => $charge->id,
                        'description' => $charge->name.' ('.$flat->bhk.')',
                        'amount' => $amount,
                    ];
                    $subtotal = number_format((float) $subtotal + (float) $amount, 2, '.', '');
                }

                if ($itemsPayload === []) {
                    continue;
                }

                $billedToUserId = $flat->bill_to === BillTo::Tenant && $flat->activeTenant
                    ? $flat->activeTenant->user_id
                    : $flat->currentOwner?->user_id;

                $sequenceBase++;
                $invoiceNo = sprintf('INV-%s-%04d', str_replace('-', '', $billingMonth), $sequenceBase);

                $invoice = Invoice::query()->create([
                    'invoice_no' => $invoiceNo,
                    'flat_id' => $flat->id,
                    'billed_to_user_id' => $billedToUserId,
                    'billing_month' => $billingMonth,
                    'due_date' => $resolvedDueDate->toDateString(),
                    'subtotal' => $subtotal,
                    'late_fee' => '0.00',
                    'total' => $subtotal,
                    'paid' => '0.00',
                    'status' => InvoiceStatus::Unpaid,
                ]);

                $invoice->items()->createMany($itemsPayload);
                $createdCount++;
            }
        });

        return $createdCount;
    }

    /**
     * Apply fixed flat late fee once to overdue invoices past the society grace period.
     */
    public function applyLateFees(): int
    {
        $society = Society::current();
        $graceDays = (int) ($society?->settings['grace_days'] ?? 10);
        $lateFee = (float) ($society?->settings['late_fee_amount'] ?? 0);

        if ($lateFee <= 0) {
            return 0;
        }

        $cutoffDate = now()->subDays($graceDays)->toDateString();

        $invoices = Invoice::query()
            ->whereNull('late_fee_applied_at')
            ->whereIn('status', [
                InvoiceStatus::Unpaid->value,
                InvoiceStatus::Partial->value,
                InvoiceStatus::Overdue->value,
            ])
            ->whereDate('due_date', '<', $cutoffDate)
            ->get();

        $updated = 0;

        DB::transaction(function () use ($invoices, $lateFee, &$updated) {
            foreach ($invoices as $invoice) {
                $newLateFee = number_format((float) $invoice->late_fee + $lateFee, 2, '.', '');
                $newTotal = number_format((float) $invoice->subtotal + (float) $newLateFee, 2, '.', '');

                $invoice->update([
                    'late_fee' => $newLateFee,
                    'total' => $newTotal,
                    'status' => InvoiceStatus::Overdue,
                    'late_fee_applied_at' => now(),
                ]);

                $invoice->items()->create([
                    'charge_type_id' => null,
                    'description' => 'Late Payment Fee',
                    'amount' => number_format($lateFee, 2, '.', ''),
                ]);

                $updated++;
            }
        });

        return $updated;
    }
}
