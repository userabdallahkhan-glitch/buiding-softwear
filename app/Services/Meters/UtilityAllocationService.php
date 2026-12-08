<?php

namespace App\Services\Meters;

use App\Enums\BillTo;
use App\Enums\InvoiceStatus;
use App\Enums\MeterScope;
use App\Enums\UtilitySplitMethod;
use App\Models\BillAllocation;
use App\Models\Flat;
use App\Models\Invoice;
use App\Models\Meter;
use App\Models\MeterAssignment;
use App\Models\MeterReading;
use App\Models\Society;
use App\Models\UtilityBill;
use App\Services\Billing\PaymentService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UtilityAllocationService
{
    public function __construct(
        protected readonly PaymentService $paymentService
    ) {}

    public function assignMeterToFlat(
        Meter $meter,
        Flat $flat,
        string $startDate,
        float $initialReading = 0,
        ?string $notes = null,
    ): MeterAssignment {
        return DB::transaction(function () use ($meter, $flat, $startDate, $initialReading, $notes) {
            MeterAssignment::query()
                ->where('meter_id', $meter->id)
                ->whereNull('end_date')
                ->update(['end_date' => $startDate]);

            return MeterAssignment::query()->create([
                'meter_id' => $meter->id,
                'flat_id' => $flat->id,
                'start_date' => $startDate,
                'initial_reading' => number_format($initialReading, 2, '.', ''),
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Split a utility bill across flats (equal, by_area, or by_usage) and push shares into flat invoices.
     */
    public function allocateAndPushToInvoices(UtilityBill $bill, ?string $targetBillingMonth = null): int
    {
        if ($bill->allocated_at !== null) {
            return 0;
        }

        $targetMonth = $targetBillingMonth ?: $bill->billing_month;
        $bill->load('meter');

        $flats = Flat::query()->with(['currentOwner', 'activeTenant'])->orderBy('id')->get();
        if ($flats->isEmpty()) {
            return 0;
        }

        $totalPaise = (int) round((float) $bill->amount * 100);
        $allocations = $this->computeShares($bill, $flats, $totalPaise);

        return DB::transaction(function () use ($bill, $targetMonth, $allocations) {
            $society = Society::current();
            $graceDays = (int) ($society?->settings['grace_days'] ?? 10);
            $monthStart = Carbon::createFromFormat('Y-m', $targetMonth)->startOfMonth();
            $seq = Invoice::query()->where('billing_month', $targetMonth)->count();

            $count = 0;

            foreach ($allocations as $entry) {
                if ($entry['paise'] <= 0) {
                    continue;
                }

                /** @var Flat $flat */
                $flat = $entry['flat'];
                $shareAmount = number_format($entry['paise'] / 100, 2, '.', '');

                $invoice = Invoice::query()
                    ->where('flat_id', $flat->id)
                    ->where('billing_month', $targetMonth)
                    ->first();

                if (! $invoice) {
                    $seq++;
                    $billedToUserId = $flat->bill_to === BillTo::Tenant && $flat->activeTenant
                        ? $flat->activeTenant->user_id
                        : $flat->currentOwner?->user_id;

                    $invoice = Invoice::query()->create([
                        'invoice_no' => sprintf('INV-%s-%04d', str_replace('-', '', $targetMonth), $seq),
                        'flat_id' => $flat->id,
                        'billed_to_user_id' => $billedToUserId,
                        'billing_month' => $targetMonth,
                        'due_date' => $monthStart->copy()->addDays($graceDays)->toDateString(),
                        'subtotal' => '0.00',
                        'late_fee' => '0.00',
                        'total' => '0.00',
                        'paid' => '0.00',
                        'status' => InvoiceStatus::Unpaid,
                    ]);
                }

                $invoice->items()->create([
                    'charge_type_id' => null,
                    'description' => "Utility Share: {$bill->meter->meter_no} ({$bill->bill_no})",
                    'amount' => $shareAmount,
                ]);

                $newSubtotal = number_format((float) $invoice->subtotal + (float) $shareAmount, 2, '.', '');
                $newTotal = number_format((float) $newSubtotal + (float) $invoice->late_fee, 2, '.', '');
                $invoice->update([
                    'subtotal' => $newSubtotal,
                    'total' => $newTotal,
                ]);

                $this->paymentService->recalculateInvoice($invoice->fresh());

                BillAllocation::query()->create([
                    'utility_bill_id' => $bill->id,
                    'flat_id' => $flat->id,
                    'units_used' => number_format($entry['units'], 2, '.', ''),
                    'amount' => $shareAmount,
                    'invoice_id' => $invoice->id,
                ]);

                $count++;
            }

            $bill->update(['allocated_at' => now()]);

            return $count;
        });
    }

    /**
     * @param  Collection<int, Flat>  $flats
     * @return array<int, array{flat: Flat, units: float, paise: int}>
     */
    protected function computeShares(UtilityBill $bill, Collection $flats, int $totalPaise): array
    {
        $weights = [];

        if ($bill->split_method === UtilitySplitMethod::Equal) {
            foreach ($flats as $flat) {
                $weights[] = ['flat' => $flat, 'units' => 0.0, 'weight' => 1.0];
            }
        } elseif ($bill->split_method === UtilitySplitMethod::ByArea) {
            foreach ($flats as $flat) {
                $weights[] = ['flat' => $flat, 'units' => 0.0, 'weight' => (float) $flat->area_sqft];
            }
        } else {
            // Proportional split by each flat's sub-meter units consumed in $bill->billing_month
            $meterType = $bill->meter->type->value;
            $monthStart = Carbon::createFromFormat('Y-m', $bill->billing_month)->startOfMonth()->toDateString();
            $monthEnd = Carbon::createFromFormat('Y-m', $bill->billing_month)->endOfMonth()->toDateString();

            foreach ($flats as $flat) {
                $meterIds = MeterAssignment::query()
                    ->where('flat_id', $flat->id)
                    ->whereDate('start_date', '<=', $monthEnd)
                    ->where(function ($q) use ($monthStart) {
                        $q->whereNull('end_date')->orWhereDate('end_date', '>', $monthStart);
                    })
                    ->whereHas('meter', fn ($q) => $q->where('scope', MeterScope::Flat->value)->where('type', $meterType))
                    ->pluck('meter_id');

                $units = $meterIds->isEmpty()
                    ? 0.0
                    : (float) MeterReading::query()
                        ->whereIn('meter_id', $meterIds)
                        ->where('billing_month', $bill->billing_month)
                        ->sum('units');

                if ($units > 0) {
                    $weights[] = ['flat' => $flat, 'units' => $units, 'weight' => $units];
                }
            }

            if ($weights === []) {
                throw new InvalidArgumentException('No sub-meter usage readings found for '.$bill->billing_month);
            }
        }

        $totalWeight = array_sum(array_column($weights, 'weight'));
        $allocated = 0;
        $result = [];
        $lastIndex = count($weights) - 1;

        foreach ($weights as $idx => $item) {
            if ($idx === $lastIndex) {
                $paise = max(0, $totalPaise - $allocated);
            } else {
                $paise = (int) floor(($totalPaise * $item['weight']) / $totalWeight);
                $allocated += $paise;
            }

            $result[] = [
                'flat' => $item['flat'],
                'units' => $item['units'],
                'paise' => $paise,
            ];
        }

        return $result;
    }
}
