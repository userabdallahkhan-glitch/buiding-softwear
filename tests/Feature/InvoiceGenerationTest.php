<?php

use App\Enums\InvoiceStatus;
use App\Models\Flat;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Billing\InvoiceGeneratorService;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('invoices generate by bhk type, respect per-flat bill_to, and are idempotent', function () {
    Artisan::call('invoices:generate', ['--month' => '2026-12']);

    expect(Invoice::where('billing_month', '2026-12')->count())->toBe(20);

    // A-101 is 1BHK (1500) + Sinking Fund (300) = 1800, billed to Owner
    $flatA101 = Flat::where('flat_no', 'A-101')->firstOrFail();
    $owner = User::where('email', 'owner@society.test')->firstOrFail();
    $inv101 = Invoice::where('flat_id', $flatA101->id)->where('billing_month', '2026-12')->firstOrFail();

    expect((float) $inv101->total)->toBe(1800.0);
    expect($inv101->billed_to_user_id)->toBe($owner->id);
    expect($inv101->status)->toBe(InvoiceStatus::Unpaid);

    // A-201 is 3BHK (3000) + Sinking Fund (300) = 3300, bill_to = tenant
    $flatA201 = Flat::where('flat_no', 'A-201')->firstOrFail();
    $tenant = User::where('email', 'tenant@society.test')->firstOrFail();
    $inv201 = Invoice::where('flat_id', $flatA201->id)->where('billing_month', '2026-12')->firstOrFail();

    expect((float) $inv201->total)->toBe(3300.0);
    expect($inv201->billed_to_user_id)->toBe($tenant->id);

    // Second run for the same month does not duplicate invoices
    $secondCount = app(InvoiceGeneratorService::class)->generateForMonth('2026-12');
    expect($secondCount)->toBe(0);
    expect(Invoice::where('billing_month', '2026-12')->count())->toBe(20);
});
