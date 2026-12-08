<?php

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Livewire\Volt\Volt;

test('seeded active user can log in via login page', function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);

    $user = User::where('email', 'admin@society.test')->firstOrFail();

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('inactive user cannot log in', function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);

    $user = User::where('email', 'owner@society.test')->firstOrFail();
    $user->update(['is_active' => false]);

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.email');

    $this->assertGuest();
});
