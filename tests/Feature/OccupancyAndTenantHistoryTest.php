<?php

use App\Enums\BillTo;
use App\Enums\OccupancyStatus;
use App\Enums\TenantStatus;
use App\Livewire\Flats\Show;
use App\Models\Flat;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\AccountInviteNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('flat can move from owner-occupied to tenant-occupied and back with tenant history preserved', function () {
    Notification::fake();

    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $flat = Flat::where('flat_no', 'A-101')->firstOrFail();
    expect($flat->occupancy_status)->toBe(OccupancyStatus::OwnerOccupied);

    // Tenant section is hidden while owner-occupied
    Livewire::actingAs($admin)
        ->test(Show::class, ['flat' => $flat])
        ->assertDontSee('Active Tenant');

    // Switch to tenant-occupied and bill to tenant
    Livewire::actingAs($admin)
        ->test(Show::class, ['flat' => $flat])
        ->set('occupancy_status', 'tenant_occupied')
        ->set('bill_to', 'tenant')
        ->call('updateOccupancy')
        ->assertHasNoErrors();

    expect($flat->fresh()->occupancy_status)->toBe(OccupancyStatus::TenantOccupied);
    expect($flat->fresh()->bill_to)->toBe(BillTo::Tenant);

    // Assign a new invited tenant
    Livewire::actingAs($admin)
        ->test(Show::class, ['flat' => $flat->fresh()])
        ->assertSee('Active Tenant')
        ->set('tenant_mode', 'new')
        ->set('tenant_name', 'Suresh Raina')
        ->set('tenant_email', 'suresh.tenant@society.test')
        ->set('tenant_phone', '+91 99000 12345')
        ->set('lease_start', '2026-01-01')
        ->set('rent_amount', 32000)
        ->set('security_deposit', 120000)
        ->set('occupants_count', 2)
        ->set('police_verified', true)
        ->call('assignTenant')
        ->assertHasNoErrors();

    $newTenantUser = User::where('email', 'suresh.tenant@society.test')->firstOrFail();
    expect($newTenantUser->hasRole('Tenant'))->toBeTrue();
    Notification::assertSentTo($newTenantUser, AccountInviteNotification::class);

    $tenantRecord = Tenant::where('flat_id', $flat->id)->where('user_id', $newTenantUser->id)->firstOrFail();
    expect($tenantRecord->status)->toBe(TenantStatus::Active);

    // Switch flat back to owner-occupied -> tenant is marked moved_out, never deleted
    Livewire::actingAs($admin)
        ->test(Show::class, ['flat' => $flat->fresh()])
        ->set('occupancy_status', 'owner_occupied')
        ->call('updateOccupancy')
        ->assertHasNoErrors()
        ->assertSee('Tenant History')
        ->assertSee('Suresh Raina');

    expect($flat->fresh()->occupancy_status)->toBe(OccupancyStatus::OwnerOccupied);
    expect($flat->fresh()->bill_to)->toBe(BillTo::Owner);
    expect($tenantRecord->fresh()->status)->toBe(TenantStatus::MovedOut);
    expect($tenantRecord->fresh()->moved_out_at)->not->toBeNull();
});
