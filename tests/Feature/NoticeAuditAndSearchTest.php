<?php

use App\Livewire\GlobalSearch;
use App\Livewire\Notices\Index as NoticesIndex;
use App\Models\AuditLog;
use App\Models\Flat;
use App\Models\Notice;
use App\Models\User;
use App\Notifications\NoticePublishedNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('admin posts pinned notice with resident notification and residents can view but not delete', function () {
    Notification::fake();

    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $owner = User::where('email', 'owner@society.test')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(NoticesIndex::class)
        ->set('title', 'AGM Meeting on Sunday')
        ->set('body', 'All owners are invited to the clubhouse at 10:00 AM.')
        ->set('isPinned', true)
        ->set('notifyResidents', true)
        ->call('createNotice')
        ->assertHasNoErrors();

    $notice = Notice::where('title', 'AGM Meeting on Sunday')->firstOrFail();
    Notification::assertSentTo($owner, NoticePublishedNotification::class);

    $this->actingAs($owner)
        ->get('/modules/notices')
        ->assertOk()
        ->assertSee('AGM Meeting on Sunday');

    Livewire::actingAs($owner)
        ->test(NoticesIndex::class)
        ->call('deleteNotice', $notice->id)
        ->assertForbidden();
});

test('model updates create audit logs visible only to society admin', function () {
    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $treasurer = User::where('email', 'treasurer@society.test')->firstOrFail();

    $flat = Flat::where('flat_no', 'A-101')->firstOrFail();
    $flat->update(['area_sqft' => 800]);

    expect(AuditLog::where('model', 'Flat')->where('model_id', $flat->id)->where('action', 'updated')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get('/modules/audit-logs')
        ->assertOk()
        ->assertSee('Flat #'.$flat->id);

    $this->actingAs($treasurer)->get('/modules/audit-logs')->assertForbidden();
});

test('global search respects user permissions', function () {
    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $tenant = User::where('email', 'tenant@society.test')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(GlobalSearch::class)
        ->set('query', 'A-101')
        ->assertSee('A-101 (Block A)');

    Livewire::actingAs($tenant)
        ->test(GlobalSearch::class)
        ->set('query', 'A-101')
        ->assertDontSee('A-101 (Block A)')
        ->set('query', 'Welcome')
        ->assertSee('Welcome to Greenwood Heights Society Portal');
});
