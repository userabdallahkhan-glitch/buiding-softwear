<?php

use App\Livewire\LanguageSwitcher;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Livewire\Livewire;

test('authenticated user can switch between english, kannada, and hindi', function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);

    $owner = User::where('email', 'owner@society.test')->firstOrFail();

    Livewire::actingAs($owner)
        ->test(LanguageSwitcher::class)
        ->call('switchLocale', 'kn');

    expect($owner->fresh()->locale)->toBe('kn');

    $this->actingAs($owner->fresh())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('ಡ್ಯಾಶ್‌ಬೋರ್ಡ್');

    Livewire::actingAs($owner->fresh())
        ->test(LanguageSwitcher::class)
        ->call('switchLocale', 'hi');

    expect($owner->fresh()->locale)->toBe('hi');

    $this->actingAs($owner->fresh())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('डैशबोर्ड');
});
