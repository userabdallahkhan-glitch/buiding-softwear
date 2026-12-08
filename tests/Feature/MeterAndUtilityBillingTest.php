<?php

use App\Enums\MeterScope;
use App\Enums\MeterType;
use App\Enums\UtilitySplitMethod;
use App\Livewire\Meters\Index as MetersIndex;
use App\Models\BillAllocation;
use App\Models\Flat;
use App\Models\Invoice;
use App\Models\Meter;
use App\Models\MeterAssignment;
use App\Models\User;
use App\Models\UtilityBill;
use App\Services\Billing\InvoiceGeneratorService;
use App\Services\Meters\UtilityAllocationService;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('common electricity bill splits equally across flats and pushes into monthly invoices', function () {
    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    app(InvoiceGeneratorService::class)->generateForMonth('2026-12');

    $commonMeter = Meter::where('meter_no', 'BESCOM-COM-01')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(MetersIndex::class)
        ->set('billMeterId', $commonMeter->id)
        ->set('billNo', 'BESCOM-2026-12')
        ->set('billMonth', '2026-12')
        ->set('billAmount', 10000)
        ->set('billDueDate', '2026-12-20')
        ->set('splitMethod', 'equal')
        ->call('createUtilityBill')
        ->assertHasNoErrors();

    $bill = UtilityBill::where('bill_no', 'BESCOM-2026-12')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(MetersIndex::class)
        ->call('allocateBill', $bill->id)
        ->assertHasNoErrors();

    expect(BillAllocation::where('utility_bill_id', $bill->id)->count())->toBe(20);
    expect((float) BillAllocation::where('utility_bill_id', $bill->id)->sum('amount'))->toBe(10000.0);

    // A-101 invoice was 1800, now 1800 + 500 = 2300
    $flatA101 = Flat::where('flat_no', 'A-101')->firstOrFail();
    $invoice = Invoice::where('flat_id', $flatA101->id)->where('billing_month', '2026-12')->firstOrFail();
    expect((float) $invoice->total)->toBe(2300.0);
});

test('sub-meter assignment preserves history and by_usage splits proportionally', function () {
    $staff = User::where('email', 'staff@society.test')->firstOrFail();
    $service = app(UtilityAllocationService::class);

    $flat1 = Flat::where('flat_no', 'A-101')->firstOrFail();
    $flat2 = Flat::where('flat_no', 'A-102')->firstOrFail();

    $meter1 = Meter::create(['type' => MeterType::Water, 'meter_no' => 'SUB-W-101', 'scope' => MeterScope::Flat]);
    $meter2 = Meter::create(['type' => MeterType::Water, 'meter_no' => 'SUB-W-102', 'scope' => MeterScope::Flat]);
    $masterWater = Meter::create(['type' => MeterType::Water, 'meter_no' => 'MASTER-W-01', 'scope' => MeterScope::Common]);

    // Assign meter1 to flat1, then reassign meter1 to flat2 -> preserves previous assignment end_date
    $a1 = $service->assignMeterToFlat($meter1, $flat1, '2026-01-01', 100);
    $service->assignMeterToFlat($meter1, $flat2, '2026-06-01', 250);
    expect($a1->fresh()->end_date)->not->toBeNull();
    expect(MeterAssignment::where('meter_id', $meter1->id)->count())->toBe(2);

    // Fresh sub-meter for flat1 for 2026-12 readings: flat1 uses 100 units, flat2 uses 200 units
    $meter1b = Meter::create(['type' => MeterType::Water, 'meter_no' => 'SUB-W-101B', 'scope' => MeterScope::Flat]);
    $service->assignMeterToFlat($meter1b, $flat1, '2026-12-01', 0);

    Livewire::actingAs($staff)
        ->test(MetersIndex::class)
        ->set('readingMeterId', $meter1b->id)
        ->set('readingMonth', '2026-12')
        ->set('readingDate', '2026-12-30')
        ->set('previousReading', 0)
        ->set('currentReading', 100)
        ->call('recordReading');

    Livewire::actingAs($staff)
        ->test(MetersIndex::class)
        ->set('readingMeterId', $meter1->id)
        ->set('readingMonth', '2026-12')
        ->set('readingDate', '2026-12-30')
        ->set('previousReading', 250)
        ->set('currentReading', 450)
        ->call('recordReading');

    $waterBill = UtilityBill::create([
        'meter_id' => $masterWater->id,
        'bill_no' => 'BWSSB-2026-12',
        'billing_month' => '2026-12',
        'amount' => 3000,
        'due_date' => '2026-12-20',
        'status' => 'unpaid',
        'split_method' => UtilitySplitMethod::ByUsage,
    ]);

    $service->allocateAndPushToInvoices($waterBill);

    $alloc1 = BillAllocation::where('utility_bill_id', $waterBill->id)->where('flat_id', $flat1->id)->firstOrFail();
    $alloc2 = BillAllocation::where('utility_bill_id', $waterBill->id)->where('flat_id', $flat2->id)->firstOrFail();

    expect((float) $alloc1->amount)->toBe(1000.0);
    expect((float) $alloc2->amount)->toBe(2000.0);

    unset($meter2);
});
