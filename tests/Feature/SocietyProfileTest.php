<?php

use App\Livewire\Society\Profile;
use App\Models\Society;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('society admin can update society profile and billing settings', function () {
    $admin = User::where('email', 'admin@society.test')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(Profile::class)
        ->set('name', 'Greenwood Residency')
        ->set('upi_id', 'greenwoodres@upi')
        ->set('late_fee_amount', 500)
        ->call('save')
        ->assertHasNoErrors();

    $society = Society::current();
    expect($society->name)->toBe('Greenwood Residency');
    expect($society->upi_id)->toBe('greenwoodres@upi');
    expect((float) $society->settings['late_fee_amount'])->toBe(500.0);
});

test('treasurer can view society profile but cannot update it', function () {
    $treasurer = User::where('email', 'treasurer@society.test')->firstOrFail();

    $this->actingAs($treasurer)->get('/modules/society')->assertOk();

    Livewire::actingAs($treasurer)
        ->test(Profile::class)
        ->set('name', 'Unauthorized Change')
        ->call('save')
        ->assertForbidden();
});

test('owner cannot access society profile', function () {
    $owner = User::where('email', 'owner@society.test')->firstOrFail();

    $this->actingAs($owner)->get('/modules/society')->assertForbidden();
});
