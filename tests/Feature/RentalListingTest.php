<?php

use App\Enums\OccupancyStatus;
use App\Enums\RentalListingStatus;
use App\Enums\TenantStatus;
use App\Livewire\Rentals\Index as RentalsIndex;
use App\Models\Flat;
use App\Models\RentalEnquiry;
use App\Models\RentalListing;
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

test('owner lists flat, admin approves, member enquires, and one click converts enquiry to tenant', function () {
    Notification::fake();

    $owner = User::where('email', 'owner@society.test')->firstOrFail();
    $admin = User::where('email', 'admin@society.test')->firstOrFail();
    $committee = User::where('email', 'committee@society.test')->firstOrFail();
    $flat = Flat::where('flat_no', 'A-101')->firstOrFail();

    // Owner posts listing -> pending approval
    Livewire::actingAs($owner)
        ->test(RentalsIndex::class)
        ->set('flatId', $flat->id)
        ->set('rentAmount', 26000)
        ->set('securityDeposit', 100000)
        ->set('availableFrom', '2026-12-15')
        ->set('description', 'Semi-furnished 1BHK with covered parking')
        ->call('createListing')
        ->assertHasNoErrors();

    $listing = RentalListing::where('flat_id', $flat->id)->firstOrFail();
    expect($listing->is_approved)->toBeFalse();

    // Another member cannot see unapproved listing yet
    Livewire::actingAs($committee)
        ->test(RentalsIndex::class)
        ->assertDontSee('Semi-furnished 1BHK with covered parking');

    // Admin approves listing
    Livewire::actingAs($admin)
        ->test(RentalsIndex::class)
        ->call('approveListing', $listing->id)
        ->assertHasNoErrors();

    expect($listing->fresh()->is_approved)->toBeTrue();

    // Member submits enquiry
    Livewire::actingAs($committee)
        ->test(RentalsIndex::class)
        ->call('openEnquiry', $listing->id)
        ->set('enquiryName', 'Deepak Verma')
        ->set('enquiryEmail', 'deepak.renter@society.test')
        ->set('enquiryPhone', '+91 99887 77665')
        ->set('enquiryMessage', 'Interested in moving in next week')
        ->call('submitEnquiry')
        ->assertHasNoErrors();

    $enquiry = RentalEnquiry::where('listing_id', $listing->id)->firstOrFail();

    // Owner converts enquiry to Tenant with one click
    Livewire::actingAs($owner)
        ->test(RentalsIndex::class)
        ->call('convertToTenant', $enquiry->id)
        ->assertHasNoErrors();

    $tenantUser = User::where('email', 'deepak.renter@society.test')->firstOrFail();
    expect($tenantUser->hasRole('Tenant'))->toBeTrue();
    Notification::assertSentTo($tenantUser, AccountInviteNotification::class);

    $tenant = Tenant::where('flat_id', $flat->id)->where('user_id', $tenantUser->id)->firstOrFail();
    expect($tenant->status)->toBe(TenantStatus::Active);
    expect($flat->fresh()->occupancy_status)->toBe(OccupancyStatus::TenantOccupied);
    expect($listing->fresh()->status)->toBe(RentalListingStatus::Rented);
    expect($enquiry->fresh()->status)->toBe('converted');
});
