<?php

use App\Livewire\Residents\Index;
use App\Models\User;
use App\Notifications\AccountInviteNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('society admin can search residents, toggle active status, and resend invites', function () {
    Notification::fake();

    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $owner = User::where('email', 'owner@society.test')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('search', 'Priya Nair')
        ->assertSee('owner@society.test')
        ->call('toggleActive', $owner->id)
        ->call('resendInvite', $owner->id);

    expect($owner->fresh()->is_active)->toBeFalse();
    Notification::assertSentTo($owner, AccountInviteNotification::class);
});
