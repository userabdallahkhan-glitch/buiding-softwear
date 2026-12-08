<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 18px; font-weight: bold; color: #111827; }
        .meta { margin-top: 4px; font-size: 11px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #e5e7eb; padding: 8px; text-align: left; }
        th { background-color: #f9fafb; font-size: 11px; text-transform: uppercase; }
        .right { text-align: right; }
        .summary { margin-top: 16px; width: 45%; margin-left: auto; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; background: #eef2ff; color: #3730a3; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $society?->name ?? 'Apartment Society' }}</div>
        <div class="meta">{{ $society?->address }}</div>
        <div class="meta">{{ $society?->phone }} · {{ $society?->email }} @if($society?->upi_id) · UPI: {{ $society->upi_id }} @endif</div>
    </div>

    <table>
        <tr>
            <td>
                <strong>Invoice No:</strong> {{ $invoice->invoice_no }}<br>
                <strong>Billing Month:</strong> {{ $invoice->billing_month }}<br>
                <strong>Due Date:</strong> {{ $invoice->due_date->format('d M Y') }}
            </td>
            <td>
                <strong>Flat:</strong> {{ $invoice->flat->block->name }} · {{ $invoice->flat->flat_no }} ({{ $invoice->flat->bhk }})<br>
                <strong>Billed To:</strong> {{ $invoice->billedToUser?->name ?? 'Owner' }}<br>
                <strong>Status:</strong> <span class="badge">{{ strtoupper($invoice->status->value) }}</span>
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ number_format((float) $item->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <th>Total</th>
            <td class="right"><strong>INR {{ number_format((float) $invoice->total, 2) }}</strong></td>
        </tr>
        <tr>
            <th>Paid</th>
            <td class="right">INR {{ number_format((float) $invoice->paid, 2) }}</td>
        </tr>
        <tr>
            <th>Balance Due</th>
            <td class="right"><strong>INR {{ number_format($invoice->balanceDue(), 2) }}</strong></td>
        </tr>
    </table>

    @if ($invoice->payments->isNotEmpty())
        <h3 style="margin-top: 24px; font-size: 13px;">Approved Payments</h3>
        <table>
            <thead>
                <tr>
                    <th>Receipt No</th>
                    <th>Date</th>
                    <th>Mode</th>
                    <th>Reference</th>
                    <th class="right">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->payments as $payment)
                    <tr>
                        <td>{{ $payment->receipt_no }}</td>
                        <td>{{ $payment->paid_on->format('d M Y') }}</td>
                        <td>{{ strtoupper($payment->mode->value) }}</td>
                        <td>{{ $payment->reference ?? '—' }}</td>
                        <td class="right">{{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
