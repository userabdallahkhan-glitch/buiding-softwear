<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\Society;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class UpiQrService
{
    public function buildUpiUri(Invoice $invoice): ?string
    {
        $society = Society::current();
        $upiId = $society?->upi_id;

        if (! $upiId) {
            return null;
        }

        $amount = number_format($invoice->balanceDue(), 2, '.', '');
        $payeeName = rawurlencode($society->name);
        $note = rawurlencode('Flat '.$invoice->flat->flat_no.' '.$invoice->billing_month);

        return "upi://pay?pa={$upiId}&pn={$payeeName}&am={$amount}&cu=INR&tn={$note}";
    }

    public function renderSvg(Invoice $invoice): ?string
    {
        $uri = $this->buildUpiUri($invoice);

        if (! $uri) {
            return null;
        }

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'scale' => 5,
            'outputBase64' => false,
        ]);

        return (new QRCode($options))->render($uri);
    }
}
