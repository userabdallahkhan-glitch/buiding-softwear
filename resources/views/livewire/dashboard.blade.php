<div>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">
                    {{ __('Dashboard') }}
                </h1>
                <p class="text-sm text-gray-500">
                    {{ __('Welcome back') }}, {{ $user->name }}
                </p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($roles as $role)
                    <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-800">
                        {{ __($role) }}
                    </span>
                @endforeach
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if ($user->hasAnyRole(['Society Admin', 'Treasurer', 'Maintenance Staff']))
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Total Flats') }}</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ $flatStats['total'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Occupied') }}</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $flatStats['owner_occupied'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Rented') }}</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $flatStats['tenant_occupied'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ __('Vacant') }}</p>
                    <p class="mt-2 text-3xl font-bold text-amber-600">{{ $flatStats['vacant'] }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @if ($user->hasAnyRole(['Society Admin', 'Treasurer']))
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Pending Dues') }}</h2>
                    <p class="mt-2 text-2xl font-bold text-gray-900">₹0.00</p>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Coming in upcoming phases') }} (Phase 3)</p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Pending Verifications') }}</h2>
                    <p class="mt-2 text-2xl font-bold text-gray-900">0</p>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Coming in upcoming phases') }} (Phase 3)</p>
                </div>
            @endif

            @if ($user->hasAnyRole(['Society Admin', 'Maintenance Staff']))
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Open Work Requests') }}</h2>
                    <p class="mt-2 text-2xl font-bold text-gray-900">0</p>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Coming in upcoming phases') }} (Phase 5)</p>
                </div>
            @endif

            @if ($user->hasAnyRole(['Owner', 'Tenant']))
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('My Dues') }}</h2>
                    <p class="mt-2 text-2xl font-bold text-gray-900">₹0.00</p>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Coming in upcoming phases') }} (Phase 3)</p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('My Requests') }}</h2>
                    <p class="mt-2 text-2xl font-bold text-gray-900">0</p>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Coming in upcoming phases') }} (Phase 5)</p>
                </div>
            @endif

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('Society Overview') }}</h2>
                <p class="mt-2 text-sm font-medium text-gray-800">{{ $society?->name ?? __('Society Manager') }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $society?->address }}</p>
                @if ($society?->upi_id)
                    <p class="mt-2 text-xs text-indigo-600">UPI: {{ $society->upi_id }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
