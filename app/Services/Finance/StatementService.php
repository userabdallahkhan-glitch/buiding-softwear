<?php

namespace App\Services\Finance;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StatementService
{
    public function filteredQuery(?string $fromDate = null, ?string $toDate = null, ?string $type = null, ?int $headId = null): Builder
    {
        return Transaction::query()
            ->with(['head', 'vendor', 'recorder'])
            ->when($fromDate, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $fromDate))
            ->when($toDate, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $toDate))
            ->when($type, fn (Builder $q) => $q->where('type', $type))
            ->when($headId, fn (Builder $q) => $q->where('head_id', $headId));
    }

    /**
     * @return array{total_income: float, total_expense: float, net_balance: float, head_summary: Collection}
     */
    public function summarize(?string $fromDate = null, ?string $toDate = null, ?string $type = null, ?int $headId = null): array
    {
        $rows = $this->filteredQuery($fromDate, $toDate, $type, $headId)->get();

        $totalIncome = (float) $rows->where('type', TransactionType::Income)->sum('amount');
        $totalExpense = (float) $rows->where('type', TransactionType::Expense)->sum('amount');

        $headSummary = $rows->groupBy('head_id')->map(function (Collection $group) {
            $first = $group->first();

            return [
                'head_name' => $first->head?->name ?? 'General',
                'type' => $first->type->value,
                'total' => (float) $group->sum('amount'),
                'count' => $group->count(),
            ];
        })->values();

        return [
            'total_income' => round($totalIncome, 2),
            'total_expense' => round($totalExpense, 2),
            'net_balance' => round($totalIncome - $totalExpense, 2),
            'head_summary' => $headSummary,
        ];
    }
}
