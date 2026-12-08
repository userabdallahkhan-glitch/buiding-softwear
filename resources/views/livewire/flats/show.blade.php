<div>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">
                    {{ $flat->block->name }} · {{ $flat->flat_no }}
                </h1>
                <p class="text-sm text-gray-500">
                    {{ $flat->bhk }} · {{ $flat->area_sqft }} sq ft · {{ __('Floor') }} {{ $flat->floor }}
                </p>
            </div>
            <a href="{{ route('modules.flats') }}" wire:navigate class="text-sm font-medium text-indigo-600 hover:underline">
                &larr; {{ __('Back to Flats') }}
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- Occupancy & Billing Target -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900">{{ __('Occupancy & Billing Target') }}</h2>
            <form wire:submit="updateOccupancy" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600">{{ __('Occupancy Status') }}</label>
                    <select wire:model.live="occupancy_status" @disabled(! $canManageFlat) class="mt-1 block w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-50">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}">{{ __($status->label()) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600">{{ __('Bill Maintenance To') }}</label>
                    <select wire:model="bill_to" @disabled(! $canManageFlat || $occupancy_status !== 'tenant_occupied') class="mt-1 block w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-50">
                        @foreach ($billToOptions as $opt)
                            <option value="{{ $opt->value }}">{{ __($opt->label()) }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($canManageFlat)
                    <div class="flex items-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ __('Update Occupancy') }}
                        </button>
                    </div>
                @endif
            </form>
        </div>

        <!-- Current Owner & Assignment -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-gray-900">{{ __('Owner Details') }}</h2>
            @if ($flat->currentOwner)
                <div class="rounded-lg bg-gray-50 p-4 text-sm">
                    <p class="font-semibold text-gray-900">{{ $flat->currentOwner->user->name }}</p>
                    <p class="text-gray-600">{{ $flat->currentOwner->user->email }} · {{ $flat->currentOwner->user->phone }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ __('Since') }}: {{ $flat->currentOwner->ownership_start->format('d M Y') }}
                        @if ($flat->currentOwner->id_proof_type)
                            · {{ $flat->currentOwner->id_proof_type }}: {{ $flat->currentOwner->id_proof_no }}
                        @endif
                    </p>
                </div>
            @else
                <p class="text-sm text-gray-500">{{ __('No owner assigned yet.') }}</p>
            @endif

            @if ($canManageResidents)
                <form wire:submit="assignOwner" class="border-t border-gray-100 pt-4 space-y-4">
                    <div class="flex items-center gap-4 text-xs font-medium">
                        <label class="inline-flex items-center gap-1.5">
                            <input type="radio" wire:model.live="owner_mode" value="new" />
                            <span>{{ __('New Owner (Create & Invite)') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5">
                            <input type="radio" wire:model.live="owner_mode" value="existing" />
                            <span>{{ __('Existing User') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @if ($owner_mode === 'existing')
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium text-gray-600">{{ __('Select User') }}</label>
                                <select wire:model="owner_user_id" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                                    <option value="">-- {{ __('Select') }} --</option>
                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                    @endforeach
                                </select>
                                @error('owner_user_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @else
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Owner Name') }}</label>
                                <input type="text" wire:model="owner_name" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                                @error('owner_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Email') }}</label>
                                <input type="email" wire:model="owner_email" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                                @error('owner_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Phone') }}</label>
                                <input type="text" wire:model="owner_phone" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Ownership Start') }}</label>
                            <input type="date" wire:model="ownership_start" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('ID Proof Type') }}</label>
                            <input type="text" wire:model="owner_id_proof_type" placeholder="Aadhaar / PAN" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('ID Proof Number') }}</label>
                            <input type="text" wire:model="owner_id_proof_no" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('ID Document') }}</label>
                            <input type="file" wire:model="owner_id_proof" class="mt-1 block w-full text-xs text-gray-600" />
                        </div>
                    </div>

                    <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-800">
                        {{ __('Assign Owner') }}
                    </button>
                </form>
            @endif
        </div>

        <!-- Conditional Tenant Management (ONLY when tenant_occupied) -->
        @if ($flat->occupancy_status->value === 'tenant_occupied')
            <div class="rounded-xl border border-indigo-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-indigo-900">{{ __('Active Tenant') }}</h2>
                    @if ($flat->activeTenant && $canManageResidents)
                        <button type="button" wire:click="markTenantMovedOut({{ $flat->activeTenant->id }})" class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                            {{ __('Mark Move-Out') }}
                        </button>
                    @endif
                </div>

                @if ($flat->activeTenant)
                    <div class="rounded-lg bg-indigo-50/60 p-4 text-sm">
                        <p class="font-semibold text-gray-900">{{ $flat->activeTenant->user->name }}</p>
                        <p class="text-gray-600">{{ $flat->activeTenant->user->email }} · {{ $flat->activeTenant->user->phone }}</p>
                        <p class="mt-1 text-xs text-gray-600">
                            {{ __('Lease') }}: {{ $flat->activeTenant->lease_start->format('d M Y') }} – {{ $flat->activeTenant->lease_end?->format('d M Y') ?? __('Ongoing') }}
                            · {{ __('Rent') }}: ₹{{ number_format((float) $flat->activeTenant->rent_amount, 2) }}
                            · {{ __('Deposit') }}: ₹{{ number_format((float) $flat->activeTenant->security_deposit, 2) }}
                            · {{ __('Occupants') }}: {{ $flat->activeTenant->occupants_count }}
                            · {{ $flat->activeTenant->police_verified ? __('Police Verified') : __('Verification Pending') }}
                        </p>
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('No active tenant assigned yet.') }}</p>
                @endif

                @if ($canManageResidents)
                    <form wire:submit="assignTenant" class="border-t border-gray-100 pt-4 space-y-4">
                        <div class="flex items-center gap-4 text-xs font-medium">
                            <label class="inline-flex items-center gap-1.5">
                                <input type="radio" wire:model.live="tenant_mode" value="new" />
                                <span>{{ __('New Tenant (Create & Invite)') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5">
                                <input type="radio" wire:model.live="tenant_mode" value="existing" />
                                <span>{{ __('Existing User') }}</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @if ($tenant_mode === 'existing')
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-gray-600">{{ __('Select User') }}</label>
                                    <select wire:model="tenant_user_id" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                                        <option value="">-- {{ __('Select') }} --</option>
                                        @foreach ($users as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                        @endforeach
                                    </select>
                                    @error('tenant_user_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            @else
                                <div>
                                    <label class="block text-xs font-medium text-gray-600">{{ __('Tenant Name') }}</label>
                                    <input type="text" wire:model="tenant_name" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                                    @error('tenant_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600">{{ __('Email') }}</label>
                                    <input type="email" wire:model="tenant_email" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                                    @error('tenant_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600">{{ __('Phone') }}</label>
                                    <input type="text" wire:model="tenant_phone" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                                </div>
                            @endif

                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Lease Start') }}</label>
                                <input type="date" wire:model="lease_start" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Lease End') }}</label>
                                <input type="date" wire:model="lease_end" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Monthly Rent') }}</label>
                                <input type="number" step="0.01" wire:model="rent_amount" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Security Deposit') }}</label>
                                <input type="number" step="0.01" wire:model="security_deposit" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Occupants Count') }}</label>
                                <input type="number" min="1" wire:model="occupants_count" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div class="flex items-center pt-5">
                                <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700">
                                    <input type="checkbox" wire:model="police_verified" class="rounded border-gray-300 text-indigo-600" />
                                    <span>{{ __('Police Verified') }}</span>
                                </label>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('ID Proof') }}</label>
                                <input type="file" wire:model="tenant_id_proof" class="mt-1 block w-full text-xs text-gray-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">{{ __('Police Verification Doc') }}</label>
                                <input type="file" wire:model="tenant_police_doc" class="mt-1 block w-full text-xs text-gray-600" />
                            </div>
                        </div>

                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                            {{ __('Assign Tenant') }}
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <!-- Tenant History (Always Preserved) -->
        @if ($flat->tenants->isNotEmpty())
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Tenant History') }}</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="px-3 py-2">{{ __('Tenant') }}</th>
                                <th class="px-3 py-2">{{ __('Lease Period') }}</th>
                                <th class="px-3 py-2">{{ __('Rent') }}</th>
                                <th class="px-3 py-2">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($flat->tenants as $tenant)
                                <tr>
                                    <td class="px-3 py-2 font-medium text-gray-900">{{ $tenant->user->name }}</td>
                                    <td class="px-3 py-2 text-gray-600">
                                        {{ $tenant->lease_start->format('d M Y') }} – {{ $tenant->moved_out_at?->format('d M Y') ?? $tenant->lease_end?->format('d M Y') ?? __('Ongoing') }}
                                    </td>
                                    <td class="px-3 py-2 text-gray-600">₹{{ number_format((float) $tenant->rent_amount, 2) }}</td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $tenant->status->value === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                                            {{ __($tenant->status->label()) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Household Members -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-gray-900">{{ __('Household Members') }}</h2>

            @if ($flat->householdMembers->isNotEmpty())
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($flat->householdMembers as $member)
                        <li class="flex items-center justify-between py-2">
                            <div>
                                <span class="font-medium text-gray-900">{{ $member->name }}</span>
                                <span class="text-xs text-gray-500">· {{ $member->relationship }} @if($member->age) ({{ $member->age }}) @endif @if($member->phone) · {{ $member->phone }} @endif</span>
                            </div>
                            @if ($canManageFlat)
                                <button type="button" wire:click="removeHouseholdMember({{ $member->id }})" class="text-xs text-red-600 hover:underline">{{ __('Remove') }}</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-gray-500">{{ __('No household members listed.') }}</p>
            @endif

            @if ($canManageFlat)
                <form wire:submit="addHouseholdMember" class="grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-5">
                    <input type="text" wire:model="member_name" placeholder="{{ __('Name') }}" class="rounded-lg border-gray-300 text-sm" />
                    <input type="text" wire:model="member_relationship" placeholder="{{ __('Relationship') }}" class="rounded-lg border-gray-300 text-sm" />
                    <input type="text" wire:model="member_phone" placeholder="{{ __('Phone') }}" class="rounded-lg border-gray-300 text-sm" />
                    <input type="number" wire:model="member_age" placeholder="{{ __('Age') }}" class="rounded-lg border-gray-300 text-sm" />
                    <button type="submit" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        + {{ __('Add Member') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
