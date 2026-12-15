<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMode;
use App\Enums\PaymentStatus;
use App\Livewire\Billing\PaymentVerification;
use App\Livewire\Resident\MyDues;
use App\Models\Flat;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\InvoiceGeneratorService;
use App\Services\Billing\PaymentService;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
    app(InvoiceGeneratorService::class)->generateForMonth('2026-12', now()->addDays(10));
});

test('resident uploads upi proof, treasurer approves partial then full payment, and pdf receipt downloads', function () {
    Storage::fake('public');

    $owner = User::where('email', 'owner@society.test')->firstOrFail();
    $treasurer = User::where('email', 'treasurer@society.test')->firstOrFail();
    $flat = Flat::where('flat_no', 'A-101')->firstOrFail();
    $invoice = Invoice::where('flat_id', $flat->id)->where('billing_month', '2026-12')->firstOrFail();

    // Owner submits partial UPI proof (1000 of 1800)
    Livewire::actingAs($owner)
        ->test(MyDues::class)
        ->assertSee('Scan & Pay via UPI')
        ->call('openUpload', $invoice->id)
        ->set('amount', 1000)
        ->set('reference', 'UTR987654321')
        ->set('paid_on', '2026-12-05')
        ->set('proof', UploadedFile::fake()->image('upi_receipt.png'))
        ->call('submitProof')
        ->assertHasNoErrors();

    $payment = Payment::where('invoice_id', $invoice->id)->firstOrFail();
    expect($payment->status)->toBe(PaymentStatus::PendingVerification);
    expect((float) $invoice->fresh()->paid)->toBe(0.0);

    // Treasurer approves the proof -> invoice becomes partial (1000 paid, 800 due)
    Livewire::actingAs($treasurer)
        ->test(PaymentVerification::class)
        ->assertSee('UTR987654321')
        ->call('approve', $payment->id)
        ->assertHasNoErrors();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Approved);
    expect($payment->fresh()->receipt_no)->not->toBeNull();
    expect((float) $invoice->fresh()->paid)->toBe(1000.0);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Partial);

    // Treasurer records remaining 800 manually -> invoice becomes paid
    app(PaymentService::class)->recordApprovedPayment(
        invoice: $invoice->fresh(),
        amount: 800,
        mode: PaymentMode::Cash,
        recordedBy: $treasurer,
    );

    expect((float) $invoice->fresh()->paid)->toBe(1800.0);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);

    // PDF receipt downloads cleanly
    $this->actingAs($owner)
        ->get(route('modules.invoices.receipt', $invoice))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('payment reversal restores balance due without deleting financial records', function () {
    $treasurer = User::where('email', 'treasurer@society.test')->firstOrFail();
    $flat = Flat::where('flat_no', 'A-101')->firstOrFail();
    $invoice = Invoice::where('flat_id', $flat->id)->where('billing_month', '2026-12')->firstOrFail();

    $service = app(PaymentService::class);
    $payment = $service->recordApprovedPayment($invoice, 1800, PaymentMode::BankTransfer, $treasurer, 'NEFT001');
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);

    $service->reversePayment($payment, $treasurer, 'Cheque bounced');

    expect(Payment::where('invoice_id', $invoice->id)->count())->toBe(2);
    expect((float) $invoice->fresh()->paid)->toBe(0.0);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid);
});
