<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class IncomeExpenseExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        public readonly Collection $transactions
    ) {}

    public function headings(): array
    {
        return [
            'Date',
            'Type',
            'Head',
            'Vendor',
            'Description',
            'Reference',
            'Amount (INR)',
        ];
    }

    public function array(): array
    {
        return $this->transactions->map(fn ($tx) => [
            $tx->transaction_date->format('Y-m-d'),
            strtoupper($tx->type->value),
            $tx->head?->name ?? '',
            $tx->vendor?->name ?? '',
            $tx->description,
            $tx->reference ?? '',
            number_format((float) $tx->amount, 2, '.', ''),
        ])->all();
    }

    public function title(): string
    {
        return 'Income & Expense';
    }
}
