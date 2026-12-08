<?php

namespace App\Services\Rentals;

use App\Actions\InviteUserAction;
use App\Enums\OccupancyStatus;
use App\Enums\RentalListingStatus;
use App\Enums\TenantStatus;
use App\Models\RentalEnquiry;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class RentalService
{
    public function __construct(
        protected readonly InviteUserAction $inviteUser
    ) {}

    /**
     * One-click conversion of a rental enquiry into an active Tenant record.
     */
    public function convertEnquiryToTenant(RentalEnquiry $enquiry): Tenant
    {
        return DB::transaction(function () use ($enquiry) {
            $listing = $enquiry->listing()->with('flat')->firstOrFail();
            $flat = $listing->flat;

            $tenantUser = $this->inviteUser->execute(
                name: $enquiry->name,
                email: $enquiry->email,
                phone: $enquiry->phone,
                role: 'Tenant',
            );

            $flat->tenants()
                ->where('status', TenantStatus::Active->value)
                ->update([
                    'status' => TenantStatus::MovedOut->value,
                    'moved_out_at' => now()->toDateString(),
                ]);

            $flat->update([
                'occupancy_status' => OccupancyStatus::TenantOccupied,
            ]);

            $tenant = Tenant::query()->create([
                'user_id' => $tenantUser->id,
                'flat_id' => $flat->id,
                'lease_start' => $listing->available_from->toDateString(),
                'rent_amount' => $listing->rent_amount,
                'security_deposit' => $listing->security_deposit,
                'occupants_count' => 1,
                'police_verified' => false,
                'status' => TenantStatus::Active,
            ]);

            $listing->update(['status' => RentalListingStatus::Rented]);
            $enquiry->update([
                'status' => 'converted',
                'converted_tenant_id' => $tenant->id,
            ]);

            return $tenant;
        });
    }
}
