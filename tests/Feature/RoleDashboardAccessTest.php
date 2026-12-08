<?php

use App\Livewire\Layout\Sidebar;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('society admin sees full menu and can access admin routes', function () {
    $admin = User::where('email', 'admin@society.test')->firstOrFail();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Total Flats');

    Livewire::actingAs($admin)
        ->test(Sidebar::class)
        ->assertSee('Society Profile')
        ->assertSee('Audit Logs')
        ->assertSee('Billing & Dues');

    $this->actingAs($admin)->get('/modules/society')->assertOk();
    $this->actingAs($admin)->get('/modules/audit-logs')->assertOk();
});

test('treasurer sees financial menu and is blocked from admin-only or maintenance routes', function () {
    $treasurer = User::where('email', 'treasurer@society.test')->firstOrFail();

    Livewire::actingAs($treasurer)
        ->test(Sidebar::class)
        ->assertSee('Billing & Dues')
        ->assertSee('Payment Verification')
        ->assertSee('Income & Expense')
        ->assertDontSee('Audit Logs')
        ->assertDontSee('Work Requests');

    $this->actingAs($treasurer)->get('/modules/billing')->assertOk();
    $this->actingAs($treasurer)->get('/modules/finance')->assertOk();
    $this->actingAs($treasurer)->get('/modules/audit-logs')->assertForbidden();
    $this->actingAs($treasurer)->get('/modules/work-requests')->assertForbidden();
});

test('maintenance staff sees operational menu and is blocked from billing and finance', function () {
    $staff = User::where('email', 'staff@society.test')->firstOrFail();

    Livewire::actingAs($staff)
        ->test(Sidebar::class)
        ->assertSee('Work Requests')
        ->assertSee('Emergencies')
        ->assertSee('Water Supply')
        ->assertSee('Meters & Bills')
        ->assertDontSee('Billing & Dues')
        ->assertDontSee('Income & Expense');

    $this->actingAs($staff)->get('/modules/work-requests')->assertOk();
    $this->actingAs($staff)->get('/modules/water')->assertOk();
    $this->actingAs($staff)->get('/modules/billing')->assertForbidden();
    $this->actingAs($staff)->get('/modules/finance')->assertForbidden();
});

test('owner sees resident menu and rentals but is blocked from admin and billing management', function () {
    $owner = User::where('email', 'owner@society.test')->firstOrFail();

    Livewire::actingAs($owner)
        ->test(Sidebar::class)
        ->assertSee('My Flats')
        ->assertSee('My Dues')
        ->assertSee('Rentals')
        ->assertDontSee('Society Profile')
        ->assertDontSee('Payment Verification');

    $this->actingAs($owner)->get('/modules/my-flats')->assertOk();
    $this->actingAs($owner)->get('/modules/rentals')->assertOk();
    $this->actingAs($owner)->get('/modules/society')->assertForbidden();
    $this->actingAs($owner)->get('/modules/billing')->assertForbidden();
});

test('tenant sees limited tenant menu and cannot access my-flats or rentals', function () {
    $tenant = User::where('email', 'tenant@society.test')->firstOrFail();

    Livewire::actingAs($tenant)
        ->test(Sidebar::class)
        ->assertSee('My Dues')
        ->assertSee('My Requests')
        ->assertSee('Water Supply')
        ->assertDontSee('My Flats')
        ->assertDontSee('Rentals')
        ->assertDontSee('Billing & Dues');

    $this->actingAs($tenant)->get('/modules/my-dues')->assertOk();
    $this->actingAs($tenant)->get('/modules/my-flats')->assertForbidden();
    $this->actingAs($tenant)->get('/modules/rentals')->assertForbidden();
    $this->actingAs($tenant)->get('/modules/billing')->assertForbidden();
});

test('multi-role user (owner + treasurer) sees combined permitted menus', function () {
    $committee = User::where('email', 'committee@society.test')->firstOrFail();

    Livewire::actingAs($committee)
        ->test(Sidebar::class)
        ->assertSee('My Flats')
        ->assertSee('Billing & Dues')
        ->assertSee('Income & Expense')
        ->assertDontSee('Audit Logs');

    $this->actingAs($committee)->get('/modules/my-flats')->assertOk();
    $this->actingAs($committee)->get('/modules/billing')->assertOk();
    $this->actingAs($committee)->get('/modules/audit-logs')->assertForbidden();
});
