<?php

use App\Enums\TransactionType;
use App\Enums\WorkRequestPriority;
use App\Enums\WorkRequestStatus;
use App\Livewire\Emergencies\Index as EmergenciesIndex;
use App\Livewire\Resident\MyRequests;
use App\Livewire\WorkRequests\Index as WorkRequestsIndex;
use App\Models\Incident;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkRequest;
use App\Notifications\EmergencyAlertNotification;
use App\Notifications\WorkRequestStatusNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('resident submits work request, admin completes it, and links cost to expense', function () {
    Notification::fake();

    $owner = User::where('email', 'owner@society.test')->firstOrFail();
    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $staff = User::where('email', 'staff@society.test')->firstOrFail();
    $vendor = Vendor::firstOrFail();

    Livewire::actingAs($owner)
        ->test(MyRequests::class)
        ->set('category', 'plumbing')
        ->set('location', 'Block A Ground Lobby')
        ->set('description', 'Pipe leakage near meter room')
        ->set('priority', 'high')
        ->call('submit')
        ->assertHasNoErrors();

    $wr = WorkRequest::where('location', 'Block A Ground Lobby')->firstOrFail();
    expect($wr->status)->toBe(WorkRequestStatus::Submitted);

    Livewire::actingAs($admin)
        ->test(WorkRequestsIndex::class)
        ->call('selectRequest', $wr->id)
        ->set('editStatus', 'completed')
        ->set('assignedUserId', $staff->id)
        ->set('assignedVendorId', $vendor->id)
        ->set('costEstimate', 1200)
        ->call('updateRequest')
        ->set('commentBody', 'Fixed valve and tested pressure.')
        ->call('addComment')
        ->set('expenseAmount', 1250)
        ->call('linkExpense')
        ->assertHasNoErrors();

    $wr->refresh();
    expect($wr->status)->toBe(WorkRequestStatus::Completed);
    expect($wr->comments()->count())->toBe(1);
    expect($wr->transaction_id)->not->toBeNull();

    $tx = Transaction::findOrFail($wr->transaction_id);
    expect($tx->type)->toBe(TransactionType::Expense);
    expect((float) $tx->amount)->toBe(1250.0);

    Notification::assertSentTo($owner, WorkRequestStatusNotification::class);
});

test('one-tap emergency notifies admin and staff immediately and escalates if unacknowledged', function () {
    Notification::fake();

    $tenant = User::where('email', 'tenant@society.test')->firstOrFail();
    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $staff = User::where('email', 'staff@society.test')->firstOrFail();

    Livewire::actingAs($tenant)
        ->test(EmergenciesIndex::class)
        ->set('location', 'Block B Lift #1')
        ->set('description', 'Lift stuck between 2nd and 3rd floor')
        ->call('triggerOneTap', 'lift_stuck')
        ->assertHasNoErrors();

    $incident = Incident::firstOrFail();
    expect($incident->workRequest->is_emergency)->toBeTrue();
    expect($incident->workRequest->priority)->toBe(WorkRequestPriority::Critical);

    Notification::assertSentTo([$admin, $staff], EmergencyAlertNotification::class);
    Notification::assertNotSentTo($tenant, EmergencyAlertNotification::class);

    // Simulate 20 minutes passing without acknowledgement -> escalation command fires
    $incident->update(['occurred_at' => now()->subMinutes(20)]);
    Notification::fake();

    Artisan::call('emergencies:escalate');

    expect($incident->fresh()->escalated_at)->not->toBeNull();
    Notification::assertSentTo($admin, EmergencyAlertNotification::class);
});
