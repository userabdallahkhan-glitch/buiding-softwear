<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Residents & Tenants') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @error('directory')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $message }}
            </div>
        @enderror

        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search name, email, phone...') }}" class="rounded-lg border-gray-300 text-sm shadow-sm" />

            <select wire:model.live="roleFilter" class="rounded-lg border-gray-300 text-sm shadow-sm">
                <option value="">{{ __('All Roles') }}</option>
                @foreach ($roles as $role)
                    <option value="{{ $role }}">{{ __($role) }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter" class="rounded-lg border-gray-300 text-sm shadow-sm">
                <option value="">{{ __('All Accounts') }}</option>
                <option value="active">{{ __('Active') }}</option>
                <option value="inactive">{{ __('Inactive') }}</option>
            </select>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Name') }}</th>
                            <th class="px-4 py-3">{{ __('Contact') }}</th>
                            <th class="px-4 py-3">{{ __('Roles') }}</th>
                            <th class="px-4 py-3">{{ __('Flats') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($users as $user)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    <div>{{ $user->email }}</div>
                                    <div class="text-xs text-gray-500">{{ $user->phone ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($user->roles as $role)
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">
                                                {{ __($role->name) }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    @php
                                        $owned = $user->ownerships->whereNull('ownership_end')->map(fn ($o) => $o->flat?->flat_no)->filter();
                                        $rented = $user->tenancies->where('status.value', 'active')->map(fn ($t) => $t->flat?->flat_no)->filter();
                                    @endphp
                                    @if ($owned->isNotEmpty())
                                        <div>{{ __('Owner') }}: {{ $owned->implode(', ') }}</div>
                                    @endif
                                    @if ($rented->isNotEmpty())
                                        <div>{{ __('Tenant') }}: {{ $rented->implode(', ') }}</div>
                                    @endif
                                    @if ($owned->isEmpty() && $rented->isEmpty())
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $user->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <button type="button" wire:click="resendInvite({{ $user->id }})" class="text-xs font-medium text-indigo-600 hover:underline">
                                        {{ __('Send Invite') }}
                                    </button>
                                    @if ($user->id !== auth()->id())
                                        <button type="button" wire:click="toggleActive({{ $user->id }})" class="text-xs font-medium text-gray-600 hover:text-gray-900">
                                            {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">{{ __('No residents found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>
