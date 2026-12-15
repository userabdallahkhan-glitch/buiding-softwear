<?php

use App\Enums\TransactionType;
use App\Enums\WorkRequestCategory;
use App\Livewire\Water\Index as WaterIndex;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WaterLog;
use App\Models\WaterSchedule;
use App\Models\WaterTanker;
use App\Models\WorkRequest;
use App\Notifications\WaterScheduleChangedNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('staff/admin can update schedule with notice, log tank levels, and record tanker order into expenses', function () {
    Notification::fake();

    $staff = User::where('email', 'staff@society.test')->firstOrFail();
    $owner = User::where('email', 'owner@society.test')->firstOrFail();
    $tankerVendor = Vendor::where('service', 'Water Tanker')->firstOrFail();

    Livewire::actingAs($staff)
        ->test(WaterIndex::class)
        ->set('scheduleSource', 'tanker')
        ->set('slotName', 'Afternoon Tanker Refill')
        ->set('startTime', '14:00')
        ->set('endTime', '15:30')
        ->set('notifyResidents', true)
        ->call('saveSchedule')
        ->assertHasNoErrors();

    Notification::assertSentTo($owner, WaterScheduleChangedNotification::class);

    Livewire::actingAs($staff)
        ->test(WaterIndex::class)
        ->set('logSource', 'borewell')
        ->set('tankName', 'Sump 1')
        ->set('tankLevel', 65)
        ->call('saveLog')
        ->assertHasNoErrors();

    expect(WaterLog::where('tank_name', 'Sump 1')->exists())->toBeTrue();

    Livewire::actingAs($staff)
        ->test(WaterIndex::class)
        ->set('tankerVendorId', $tankerVendor->id)
        ->set('quantityLitres', 12000)
        ->set('tankerCost', 1500)
        ->set('orderedOn', now()->toDateString())
        ->call('saveTankerOrder')
        ->assertHasNoErrors();

    $tanker = WaterTanker::firstOrFail();
    expect($tanker->transaction_id)->not->toBeNull();

    $tx = Transaction::findOrFail($tanker->transaction_id);
    expect($tx->type)->toBe(TransactionType::Expense);
    expect((float) $tx->amount)->toBe(1500.0);
});

test('resident can submit water complaint as work request but cannot manage logs or tankers', function () {
    $tenant = User::where('email', 'tenant@society.test')->firstOrFail();

    Livewire::actingAs($tenant)
        ->test(WaterIndex::class)
        ->set('complaintType', 'Low Pressure')
        ->set('complaintLocation', 'A-201 Bathroom')
        ->set('complaintDescription', 'Very low water pressure since morning')
        ->call('submitWaterComplaint')
        ->assertHasNoErrors();

    $wr = WorkRequest::where('location', 'A-201 Bathroom')->firstOrFail();
    expect($wr->category)->toBe(WorkRequestCategory::Water);

    Livewire::actingAs($tenant)
        ->test(WaterIndex::class)
        ->call('saveTankerOrder')
        ->assertForbidden();
});

test('staff/admin can edit and delete schedules, see validation errors, and view pump times in log table', function () {
    $staff = User::where('email', 'staff@society.test')->firstOrFail();
    $tenant = User::where('email', 'tenant@society.test')->firstOrFail();
    $schedule = WaterSchedule::firstOrFail();

    Livewire::actingAs($staff)
        ->test(WaterIndex::class)
        ->call('editSchedule', $schedule->id)
        ->assertSet('editingScheduleId', $schedule->id)
        ->set('slotName', 'Updated Morning Slot')
        ->set('startTime', '06:30')
        ->set('endTime', '08:30')
        ->set('notifyResidents', false)
        ->call('saveSchedule')
        ->assertHasNoErrors()
        ->assertSet('editingScheduleId', null)
        ->assertSee('Updated Morning Slot');

    expect($schedule->fresh()->slot_name)->toBe('Updated Morning Slot');

    Livewire::actingAs($staff)
        ->test(WaterIndex::class)
        ->call('deleteSchedule', $schedule->id)
        ->assertDontSee('Updated Morning Slot');

    expect(WaterSchedule::find($schedule->id))->toBeNull();

    Livewire::actingAs($staff)
        ->test(WaterIndex::class)
        ->set('slotName', '')
        ->call('saveSchedule')
        ->assertHasErrors(['slotName'])
        ->set('tankName', '')
        ->call('saveLog')
        ->assertHasErrors(['tankName'])
        ->set('tankName', 'Overhead Tank B')
        ->set('tankLevel', 90)
        ->set('pumpOn', '2026-12-15T08:00')
        ->set('pumpOff', '2026-12-15T09:30')
        ->call('saveLog')
        ->assertHasNoErrors()
        ->assertSee('15 Dec, 08:00')
        ->assertSee('15 Dec, 09:30');

    Livewire::actingAs($tenant)
        ->test(WaterIndex::class)
        ->call('deleteSchedule', WaterSchedule::firstOrFail()->id)
        ->assertForbidden();
});
