<?php

use App\Livewire\Flats\Index;
use App\Models\Block;
use App\Models\Flat;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SocietyDemoSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleAndPermissionSeeder::class, SocietyDemoSeeder::class]);
});

test('society admin can create a block and a flat', function () {
    $admin = User::where('email', 'admin@society.test')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('newBlockName', 'Block C')
        ->call('createBlock')
        ->assertHasNoErrors();

    $blockC = Block::where('name', 'Block C')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('block_id', $blockC->id)
        ->set('floor', 1)
        ->set('flat_no', 'C-101')
        ->set('area_sqft', 1350)
        ->set('bhk', '3BHK')
        ->set('occupancy_status', 'vacant')
        ->call('saveFlat')
        ->assertHasNoErrors();

    expect(Flat::where('flat_no', 'C-101')->exists())->toBeTrue();
});

test('owner can view own flat and my-flats but cannot view another owners flat', function () {
    $owner = User::where('email', 'owner@society.test')->firstOrFail();
    $ownFlat = Flat::where('flat_no', 'A-101')->firstOrFail();
    $otherFlat = Flat::where('flat_no', 'A-102')->firstOrFail();

    $this->actingAs($owner)
        ->get('/modules/my-flats')
        ->assertOk()
        ->assertSee('A-101');

    $this->actingAs($owner)->get(route('modules.flats.show', $ownFlat))->assertOk();
    $this->actingAs($owner)->get(route('modules.flats.show', $otherFlat))->assertForbidden();
});
