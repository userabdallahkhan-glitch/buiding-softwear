<?php

use App\Livewire\Emergencies\Index as EmergenciesIndex;
use App\Livewire\NotificationBell;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('notification bell displays unread notifications, marks one as read, and marks all as read', function () {
    Mail::fake();

    $tenant = User::where('email', 'tenant@society.test')->firstOrFail();
    $admin = User::where('email', 'admin@society.test')->firstOrFail();

    // Trigger a real emergency (no Notification::fake()) so database notifications are persisted
    Livewire::actingAs($tenant)
        ->test(EmergenciesIndex::class)
        ->set('location', 'Block A Main Gate')
        ->set('description', 'Power outage in Block A')
        ->call('triggerOneTap', 'power_failure');

    expect($admin->fresh()->unreadNotifications()->count())->toBe(1);

    Livewire::actingAs($admin)
        ->test(NotificationBell::class)
        ->assertSee('Emergency Alert')
        ->assertSee('Block A Main Gate');

    $notificationId = $admin->fresh()->unreadNotifications()->firstOrFail()->id;

    Livewire::actingAs($admin)
        ->test(NotificationBell::class)
        ->call('markAsRead', $notificationId);

    expect($admin->fresh()->unreadNotifications()->count())->toBe(0);

    // Trigger a second emergency and verify markAllAsRead clears it
    Livewire::actingAs($tenant)
        ->test(EmergenciesIndex::class)
        ->set('location', 'Block B Basement')
        ->call('triggerOneTap', 'flooding');

    expect($admin->fresh()->unreadNotifications()->count())->toBe(1);

    Livewire::actingAs($admin)
        ->test(NotificationBell::class)
        ->call('markAllAsRead');

    expect($admin->fresh()->unreadNotifications()->count())->toBe(0);
});
