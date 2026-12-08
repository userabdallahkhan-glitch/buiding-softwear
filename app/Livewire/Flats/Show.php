<?php

namespace App\Livewire\Flats;

use App\Actions\InviteUserAction;
use App\Enums\BillTo;
use App\Enums\OccupancyStatus;
use App\Enums\TenantStatus;
use App\Models\Flat;
use App\Models\HouseholdMember;
use App\Models\Owner;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    public Flat $flat;

    public string $occupancy_status = 'vacant';

    public string $bill_to = 'owner';

    // Owner assignment form
    public string $owner_mode = 'new';

    public ?int $owner_user_id = null;

    public string $owner_name = '';

    public string $owner_email = '';

    public string $owner_phone = '';

    public string $ownership_start = '';

    public string $owner_id_proof_type = '';

    public string $owner_id_proof_no = '';

    public $owner_id_proof;

    // Tenant assignment form (active only when tenant_occupied)
    public string $tenant_mode = 'new';

    public ?int $tenant_user_id = null;

    public string $tenant_name = '';

    public string $tenant_email = '';

    public string $tenant_phone = '';

    public string $lease_start = '';

    public string $lease_end = '';

    public float $rent_amount = 0;

    public float $security_deposit = 0;

    public int $occupants_count = 1;

    public bool $police_verified = false;

    public $tenant_id_proof;

    public $tenant_police_doc;

    // Household member form
    public string $member_name = '';

    public string $member_relationship = '';

    public string $member_phone = '';

    public ?int $member_age = null;

    public function mount(Flat $flat): void
    {
        Gate::authorize('view', $flat);

        $this->flat = $flat;
        $this->occupancy_status = $flat->occupancy_status->value;
        $this->bill_to = $flat->bill_to->value;
        $this->ownership_start = now()->toDateString();
        $this->lease_start = now()->toDateString();
    }

    public function updateOccupancy(): void
    {
        Gate::authorize('update', $this->flat);

        $validated = $this->validate([
            'occupancy_status' => ['required', Rule::enum(OccupancyStatus::class)],
            'bill_to' => ['required', Rule::enum(BillTo::class)],
        ]);

        DB::transaction(function () use ($validated) {
            $newStatus = OccupancyStatus::from($validated['occupancy_status']);
            $billTo = $newStatus === OccupancyStatus::TenantOccupied
                ? BillTo::from($validated['bill_to'])
                : BillTo::Owner;

            if ($newStatus !== OccupancyStatus::TenantOccupied) {
                $this->flat->tenants()
                    ->where('status', TenantStatus::Active->value)
                    ->update([
                        'status' => TenantStatus::MovedOut->value,
                        'moved_out_at' => now()->toDateString(),
                        'lease_end' => DB::raw('COALESCE(lease_end, CURRENT_DATE)'),
                    ]);
            }

            $this->flat->update([
                'occupancy_status' => $newStatus,
                'bill_to' => $billTo,
            ]);

            $this->bill_to = $billTo->value;
        });

        $this->flat->refresh();
        session()->flash('status', __('Occupancy status updated.'));
    }

    public function assignOwner(InviteUserAction $inviteUser): void
    {
        Gate::authorize('create', Owner::class);

        $rules = [
            'owner_mode' => ['required', Rule::in(['existing', 'new'])],
            'ownership_start' => ['required', 'date'],
            'owner_id_proof_type' => ['nullable', 'string', 'max:50'],
            'owner_id_proof_no' => ['nullable', 'string', 'max:100'],
            'owner_id_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ];

        if ($this->owner_mode === 'existing') {
            $rules['owner_user_id'] = ['required', 'exists:users,id'];
        } else {
            $rules['owner_name'] = ['required', 'string', 'max:255'];
            $rules['owner_email'] = ['required', 'email', 'max:255'];
            $rules['owner_phone'] = ['nullable', 'string', 'max:20'];
        }

        $validated = $this->validate($rules);

        DB::transaction(function () use ($validated, $inviteUser) {
            if ($this->owner_mode === 'existing') {
                $user = User::query()->findOrFail($validated['owner_user_id']);
                if (! $user->hasRole('Owner')) {
                    $user->assignRole('Owner');
                }
            } else {
                $user = $inviteUser->execute(
                    $validated['owner_name'],
                    $validated['owner_email'],
                    $validated['owner_phone'] ?: null,
                    'Owner'
                );
            }

            $this->flat->owners()
                ->whereNull('ownership_end')
                ->update([
                    'ownership_end' => $validated['ownership_start'],
                    'is_primary' => false,
                ]);

            $idProofPath = $this->owner_id_proof
                ? $this->owner_id_proof->store('documents/owners', 'public')
                : null;

            Owner::query()->create([
                'user_id' => $user->id,
                'flat_id' => $this->flat->id,
                'ownership_start' => $validated['ownership_start'],
                'id_proof_type' => $validated['owner_id_proof_type'] ?: null,
                'id_proof_no' => $validated['owner_id_proof_no'] ?: null,
                'id_proof_path' => $idProofPath,
                'is_primary' => true,
            ]);
        });

        $this->reset(['owner_name', 'owner_email', 'owner_phone', 'owner_id_proof_type', 'owner_id_proof_no', 'owner_id_proof', 'owner_user_id']);
        $this->flat->refresh();
        session()->flash('status', __('Owner assigned to flat.'));
    }

    public function assignTenant(InviteUserAction $inviteUser): void
    {
        Gate::authorize('create', Tenant::class);

        if ($this->flat->occupancy_status !== OccupancyStatus::TenantOccupied) {
            $this->addError('tenant_name', __('Flat must be marked Tenant Occupied before assigning a tenant.'));

            return;
        }

        $rules = [
            'tenant_mode' => ['required', Rule::in(['existing', 'new'])],
            'lease_start' => ['required', 'date'],
            'lease_end' => ['nullable', 'date', 'after_or_equal:lease_start'],
            'rent_amount' => ['required', 'numeric', 'min:0'],
            'security_deposit' => ['required', 'numeric', 'min:0'],
            'occupants_count' => ['required', 'integer', 'min:1', 'max:20'],
            'police_verified' => ['boolean'],
            'tenant_id_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'tenant_police_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ];

        if ($this->tenant_mode === 'existing') {
            $rules['tenant_user_id'] = ['required', 'exists:users,id'];
        } else {
            $rules['tenant_name'] = ['required', 'string', 'max:255'];
            $rules['tenant_email'] = ['required', 'email', 'max:255'];
            $rules['tenant_phone'] = ['nullable', 'string', 'max:20'];
        }

        $validated = $this->validate($rules);

        DB::transaction(function () use ($validated, $inviteUser) {
            if ($this->tenant_mode === 'existing') {
                $user = User::query()->findOrFail($validated['tenant_user_id']);
                if (! $user->hasRole('Tenant')) {
                    $user->assignRole('Tenant');
                }
            } else {
                $user = $inviteUser->execute(
                    $validated['tenant_name'],
                    $validated['tenant_email'],
                    $validated['tenant_phone'] ?: null,
                    'Tenant'
                );
            }

            $this->flat->tenants()
                ->where('status', TenantStatus::Active->value)
                ->update([
                    'status' => TenantStatus::MovedOut->value,
                    'moved_out_at' => now()->toDateString(),
                ]);

            $idProofPath = $this->tenant_id_proof
                ? $this->tenant_id_proof->store('documents/tenants', 'public')
                : null;

            $policeDocPath = $this->tenant_police_doc
                ? $this->tenant_police_doc->store('documents/tenants', 'public')
                : null;

            Tenant::query()->create([
                'user_id' => $user->id,
                'flat_id' => $this->flat->id,
                'lease_start' => $validated['lease_start'],
                'lease_end' => $validated['lease_end'] ?: null,
                'rent_amount' => $validated['rent_amount'],
                'security_deposit' => $validated['security_deposit'],
                'occupants_count' => $validated['occupants_count'],
                'police_verified' => (bool) $validated['police_verified'],
                'id_proof_path' => $idProofPath,
                'police_verification_path' => $policeDocPath,
                'status' => TenantStatus::Active,
            ]);
        });

        $this->reset(['tenant_name', 'tenant_email', 'tenant_phone', 'tenant_id_proof', 'tenant_police_doc', 'tenant_user_id']);
        $this->flat->refresh();
        session()->flash('status', __('Tenant assigned to flat.'));
    }

    public function markTenantMovedOut(int $tenantId): void
    {
        $tenant = Tenant::query()->where('flat_id', $this->flat->id)->findOrFail($tenantId);
        Gate::authorize('update', $tenant);

        $tenant->update([
            'status' => TenantStatus::MovedOut,
            'moved_out_at' => now()->toDateString(),
            'lease_end' => $tenant->lease_end ?? now()->toDateString(),
        ]);

        $this->flat->refresh();
        session()->flash('status', __('Tenant marked as moved out. History preserved.'));
    }

    public function addHouseholdMember(): void
    {
        Gate::authorize('update', $this->flat);

        $validated = $this->validate([
            'member_name' => ['required', 'string', 'max:100'],
            'member_relationship' => ['required', 'string', 'max:50'],
            'member_phone' => ['nullable', 'string', 'max:20'],
            'member_age' => ['nullable', 'integer', 'min:0', 'max:120'],
        ]);

        $this->flat->householdMembers()->create([
            'name' => $validated['member_name'],
            'relationship' => $validated['member_relationship'],
            'phone' => $validated['member_phone'] ?: null,
            'age' => $validated['member_age'],
        ]);

        $this->reset(['member_name', 'member_relationship', 'member_phone', 'member_age']);
        $this->flat->refresh();
    }

    public function removeHouseholdMember(int $memberId): void
    {
        Gate::authorize('update', $this->flat);

        HouseholdMember::query()
            ->where('flat_id', $this->flat->id)
            ->where('id', $memberId)
            ->delete();

        $this->flat->refresh();
    }

    public function render()
    {
        $this->flat->load([
            'block',
            'currentOwner.user',
            'owners.user',
            'activeTenant.user',
            'tenants.user',
            'householdMembers',
        ]);

        return view('livewire.flats.show', [
            'canManageFlat' => Auth::user()->can('update', $this->flat),
            'canManageResidents' => Auth::user()->can('residents.manage'),
            'users' => Auth::user()->can('residents.manage') ? User::query()->orderBy('name')->get(['id', 'name', 'email']) : collect(),
            'statuses' => OccupancyStatus::cases(),
            'billToOptions' => BillTo::cases(),
        ]);
    }
}
