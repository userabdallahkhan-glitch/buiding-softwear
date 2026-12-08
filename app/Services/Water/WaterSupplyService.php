<?php

namespace App\Services\Water;

use App\Enums\TransactionType;
use App\Models\IncomeExpenseHead;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WaterTanker;
use Illuminate\Support\Facades\DB;

class WaterSupplyService
{
    /**
     * Record a water tanker delivery and auto-post it to Income & Expense under "Water Tanker".
     */
    public function recordTankerOrder(
        ?int $vendorId,
        int $quantityLitres,
        float $cost,
        string $orderedOn,
        User $actor,
        ?string $notes = null,
    ): WaterTanker {
        return DB::transaction(function () use ($vendorId, $quantityLitres, $cost, $orderedOn, $actor, $notes) {
            $head = IncomeExpenseHead::query()->firstOrCreate(
                ['type' => TransactionType::Expense->value, 'name' => 'Water Tanker'],
                ['is_system' => false, 'is_active' => true]
            );

            $tx = Transaction::query()->create([
                'head_id' => $head->id,
                'vendor_id' => $vendorId,
                'type' => TransactionType::Expense,
                'amount' => number_format($cost, 2, '.', ''),
                'transaction_date' => $orderedOn,
                'description' => "Water Tanker ({$quantityLitres} L)".($notes ? " - {$notes}" : ''),
                'recorded_by' => $actor->id,
            ]);

            return WaterTanker::query()->create([
                'vendor_id' => $vendorId,
                'quantity_litres' => $quantityLitres,
                'cost' => number_format($cost, 2, '.', ''),
                'ordered_on' => $orderedOn,
                'transaction_id' => $tx->id,
                'recorded_by' => $actor->id,
                'notes' => $notes,
            ]);
        });
    }
}
