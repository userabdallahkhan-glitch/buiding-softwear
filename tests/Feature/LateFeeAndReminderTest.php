<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Notifications\MaintenanceDueReminderNotification;
use App\Services\Billing\InvoiceGeneratorService;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('late fee applies once after grace period and due reminders queue for defaulters', function () {
    Notification::fake();

    // Generate invoices with a due date 15 days ago (past 10-day grace period)
    app(InvoiceGeneratorService::class)->generateForMonth('2026-11', now()->subDays(15));

    Artisan::call('invoices:apply-late-fees');

    $invoice = Invoice::where('billing_month', '2026-11')->firstOrFail();
    expect((float) $invoice->late_fee)->toBe(250.0);
    expect((float) $invoice->total)->toBe((float) $invoice->subtotal + 250.0);
    expect($invoice->status)->toBe(InvoiceStatus::Overdue);
    expect($invoice->late_fee_applied_at)->not->toBeNull();

    // Running again does not double-charge late fee
    Artisan::call('invoices:apply-late-fees');
    expect((float) $invoice->fresh()->late_fee)->toBe(250.0);

    // Send reminders queues notification to billed_to_user
    Artisan::call('invoices:send-reminders');
    Notification::assertSentTo($invoice->billedToUser, MaintenanceDueReminderNotification::class);
});
