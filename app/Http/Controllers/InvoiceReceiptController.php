<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Society;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class InvoiceReceiptController extends Controller
{
    public function __invoke(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load([
            'flat.block',
            'billedToUser',
            'items',
            'payments' => fn ($q) => $q->where('status', PaymentStatus::Approved->value),
        ]);

        $pdf = Pdf::loadView('pdf.invoice-receipt', [
            'society' => Society::current(),
            'invoice' => $invoice,
        ]);

        return $pdf->download($invoice->invoice_no.'.pdf');
    }
}
