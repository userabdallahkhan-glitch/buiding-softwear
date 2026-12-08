<?php

use App\Enums\PaymentMode;
use App\Enums\TransactionType;
use App\Livewire\Finance\Index;
use App\Models\Flat;
use App\Models\IncomeExpenseHead;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Billing\InvoiceGeneratorService;
use App\Services\Billing\PaymentService;
use App\Services\Finance\StatementService;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('maintenance payments auto-post to income and statement balances against expenses', function () {
    Storage::fake('public');

    $treasurer = User::where('email', 'treasurer@society.test')->firstOrFail();
    app(InvoiceGeneratorService::class)->generateForMonth('2026-12');

    $flat = Flat::where('flat_no', 'A-101')->firstOrFail();
    $invoice = Invoice::where('flat_id', $flat->id)->where('billing_month', '2026-12')->firstOrFail();

    // Record 1800 maintenance payment -> auto-posts 1800 Income transaction
    $payment = app(PaymentService::class)->recordApprovedPayment(
        invoice: $invoice,
        amount: 1800,
        mode: PaymentMode::BankTransfer,
        recordedBy: $treasurer,
        reference: 'NEFT1234',
        paidOn: now()->toDateString(),
    );

    $incomeTx = Transaction::where('payment_id', $payment->id)->first();
    expect($incomeTx)->not->toBeNull();
    expect((float) $incomeTx->amount)->toBe(1800.0);
    expect($incomeTx->type)->toBe(TransactionType::Income);

    // Record 500 expense via Livewire with vendor and bill attachment
    $expenseHead = IncomeExpenseHead::where('type', TransactionType::Expense->value)->firstOrFail();
    $vendor = Vendor::firstOrFail();

    Livewire::actingAs($treasurer)
        ->test(Index::class)
        ->set('entryType', 'expense')
        ->set('entryHeadId', $expenseHead->id)
        ->set('entryVendorId', $vendor->id)
        ->set('entryAmount', 500)
        ->set('entryDate', now()->toDateString())
        ->set('entryDescription', 'Monthly Security Guard Bill')
        ->set('entryAttachment', UploadedFile::fake()->create('bill.pdf', 100, 'application/pdf'))
        ->call('saveTransaction')
        ->assertHasNoErrors();

    $summary = app(StatementService::class)->summarize(
        now()->startOfMonth()->toDateString(),
        now()->endOfMonth()->toDateString()
    );

    expect($summary['total_income'])->toBe(1800.0);
    expect($summary['total_expense'])->toBe(500.0);
    expect($summary['net_balance'])->toBe(1300.0);

    // Reversing the payment posts a negative reversal transaction (-1800)
    app(PaymentService::class)->reversePayment($payment, $treasurer, 'Bank bounce');
    $summaryAfterReversal = app(StatementService::class)->summarize(
        now()->startOfMonth()->toDateString(),
        now()->endOfMonth()->toDateString()
    );
    expect($summaryAfterReversal['total_income'])->toBe(0.0);
    expect($summaryAfterReversal['net_balance'])->toBe(-500.0);
});

test('finance statement exports to pdf and excel and blocks unauthorized roles', function () {
    $treasurer = User::where('email', 'treasurer@society.test')->firstOrFail();
    $owner = User::where('email', 'owner@society.test')->firstOrFail();

    $this->actingAs($owner)->get('/modules/finance')->assertForbidden();
    $this->actingAs($owner)->get('/modules/finance/export/pdf')->assertForbidden();

    $this->actingAs($treasurer)
        ->get('/modules/finance/export/pdf')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($treasurer)
        ->get('/modules/finance/export/excel')
        ->assertOk();
});
