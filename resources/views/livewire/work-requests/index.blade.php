<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Work Requests') }}</h1>
    </x-slot>

    <div class="space-y-6">
        <div class="flex justify-end">
            <button type="button" wire:click="$toggle('showCreateForm')" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                + {{ __('New Work Request') }}
            </button>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($showCreateForm)
            <form wire:submit="createRequest" class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm space-y-4">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('Submit Work Request') }}</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Category') }}</label>
                        <select wire:model="category" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            @foreach ($categories as $cat)
                                @if ($cat->value !== 'emergency')
                                    <option value="{{ $cat->value }}">{{ __($cat->label()) }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Location') }}</label>
                        <input type="text" wire:model="location" placeholder="Block A Lift Lobby" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        @error('location') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Priority') }}</label>
                        <select wire:model="priority" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                            @foreach ($priorities as $pri)
                                <option value="{{ $pri->value }}">{{ __($pri->label()) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600">{{ __('Description') }}</label>
                        <textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 text-sm"></textarea>
                        @error('description') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Photo') }}</label>
                        <input type="file" wire:model="photo" accept="image/*" class="mt-1 block w-full text-xs text-gray-600" />
                    </div>
                </div>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">{{ __('Submit Request') }}</button>
            </form>
        @endif

        <!-- Filters -->
        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search request no, location...') }}" class="rounded-lg border-gray-300 text-sm" />
            <select wire:model.live="statusFilter" class="rounded-lg border-gray-300 text-sm">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}">{{ __($st->label()) }}</option>
                @endforeach
            </select>
            <select wire:model.live="priorityFilter" class="rounded-lg border-gray-300 text-sm">
                <option value="">{{ __('All Priorities') }}</option>
                @foreach ($priorities as $pri)
                    <option value="{{ $pri->value }}">{{ __($pri->label()) }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Queue -->
            <div class="lg:col-span-2 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">{{ __('Request') }}</th>
                                <th class="px-4 py-3">{{ __('Location / Issue') }}</th>
                                <th class="px-4 py-3">{{ __('Priority') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($requests as $wr)
                                <tr class="{{ $wr->is_emergency ? 'bg-red-50/70' : 'hover:bg-gray-50' }}">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900">{{ $wr->request_no }}</div>
                                        @if ($wr->is_emergency)
                                            <span class="inline-flex rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-bold uppercase text-white">EMERGENCY</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $wr->location }}</div>
                                        <div class="text-xs text-gray-500">{{ __($wr->category->label()) }} · {{ $wr->raiser?->name }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $wr->priority->value === 'critical' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700' }}">
                                            {{ __($wr->priority->label()) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-medium text-gray-700">{{ __($wr->status->label()) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" wire:click="selectRequest({{ $wr->id }})" class="text-xs font-semibold text-indigo-600 hover:underline">
                                            {{ __('Manage') }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">{{ __('No work requests found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-4 py-3">{{ $requests->links() }}</div>
            </div>

            <!-- Detail / Manage Panel -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-4">
                @if ($selected)
                    <h2 class="text-base font-bold text-gray-900">{{ $selected->request_no }}</h2>
                    <p class="text-sm text-gray-700">{{ $selected->description }}</p>
                    <p class="text-xs text-gray-500">{{ __('Assigned') }}: {{ $selected->assignedUser?->name ?? $selected->assignedVendor?->name ?? __('Unassigned') }}</p>

                    <form wire:submit="updateRequest" class="space-y-3 border-t border-gray-100 pt-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Status') }}</label>
                            <select wire:model="editStatus" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->value }}">{{ __($st->label()) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Priority') }}</label>
                            <select wire:model="editPriority" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                                @foreach ($priorities as $pri)
                                    <option value="{{ $pri->value }}">{{ __($pri->label()) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Assign Staff') }}</label>
                            <select wire:model="assignedUserId" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                                <option value="">— {{ __('None') }} —</option>
                                @foreach ($staffUsers as $su)
                                    <option value="{{ $su->id }}">{{ $su->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Assign Vendor') }}</label>
                            <select wire:model="assignedVendorId" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                                <option value="">— {{ __('None') }} —</option>
                                @foreach ($vendors as $v)
                                    <option value="{{ $v->id }}">{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600">{{ __('Estimated Cost (₹)') }}</label>
                            <input type="number" step="0.01" wire:model="costEstimate" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" />
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">{{ __('Update Request') }}</button>
                    </form>

                    @if (in_array($selected->status->value, ['completed', 'closed'], true))
                        <div class="border-t border-gray-100 pt-3">
                            @if ($selected->transaction_id)
                                <p class="text-xs font-semibold text-emerald-700">{{ __('Linked to Expense') }} (₹{{ number_format((float) $selected->actual_cost, 2) }})</p>
                            @else
                                <form wire:submit="linkExpense" class="flex items-center gap-2">
                                    <input type="number" step="0.01" wire:model="expenseAmount" placeholder="{{ __('Actual Cost ₹') }}" class="w-full rounded-lg border-gray-300 text-sm" />
                                    <button type="submit" class="shrink-0 rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white">{{ __('Post Expense') }}</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    <div class="border-t border-gray-100 pt-3 space-y-2">
                        <p class="text-xs font-semibold text-gray-500 uppercase">{{ __('Comments') }}</p>
                        @foreach ($selected->comments as $c)
                            <div class="rounded bg-gray-50 p-2 text-xs">
                                <span class="font-semibold text-gray-900">{{ $c->user->name }}:</span>
                                <span class="text-gray-700">{{ $c->body }}</span>
                            </div>
                        @endforeach
                        <form wire:submit="addComment" class="flex gap-2">
                            <input type="text" wire:model="commentBody" placeholder="{{ __('Add comment...') }}" class="w-full rounded-lg border-gray-300 text-xs" />
                            <button type="submit" class="rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-semibold">{{ __('Send') }}</button>
                        </form>
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('Select a work request to manage status, assignment, comments, or expense linking.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
