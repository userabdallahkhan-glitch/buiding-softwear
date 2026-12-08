<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Income &amp; Expenditure Statement</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; }
        .meta { font-size: 10px; color: #4b5563; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #e5e7eb; padding: 6px; text-align: left; }
        th { background-color: #f9fafb; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
        .kpi { margin-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $society?->name ?? 'Apartment Society' }} — Income &amp; Expenditure Statement</div>
        <div class="meta">Period: {{ $fromDate ?? 'Start' }} to {{ $toDate ?? 'Present' }}</div>
    </div>

    <table class="kpi">
        <tr>
            <th>Total Income</th>
            <th>Total Expense</th>
            <th>Net Balance</th>
        </tr>
        <tr>
            <td><strong>INR {{ number_format($summary['total_income'], 2) }}</strong></td>
            <td><strong>INR {{ number_format($summary['total_expense'], 2) }}</strong></td>
            <td><strong>INR {{ number_format($summary['net_balance'], 2) }}</strong></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Head</th>
                <th>Vendor</th>
                <th>Description</th>
                <th class="right">Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transactions as $tx)
                <tr>
                    <td>{{ $tx->transaction_date->format('d M Y') }}</td>
                    <td>{{ strtoupper($tx->type->value) }}</td>
                    <td>{{ $tx->head?->name ?? '—' }}</td>
                    <td>{{ $tx->vendor?->name ?? '—' }}</td>
                    <td>{{ $tx->description }}</td>
                    <td class="right">{{ number_format((float) $tx->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
