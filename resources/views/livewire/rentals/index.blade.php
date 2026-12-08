<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Rentals') }}</h1>
    </x-slot>

    <div class="space-y-6">
        <div class="flex justify-end">
            @if ($myFlats->isNotEmpty())
                <button type="button" wire:click="$toggle('showCreateForm')" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                    + {{ __('List Flat for Rent') }}
                </button>
            @endif
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($showCreateForm)
            <form wire:submit="createListing" class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm space-y-4">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('Post Flat Available for Rent') }}</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <select wire:model="flatId" class="rounded-lg border-gray-300 text-sm">
                        <option value="">-- {{ __('Select Flat') }} --</option>
                        @foreach ($myFlats as $f)
                            <option value="{{ $f->id }}">{{ $f->flat_no }} ({{ $f->block->name }} · {{ $f->bhk }})</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.01" wire:model="rentAmount" placeholder="{{ __('Monthly Rent ₹') }}" class="rounded-lg border-gray-300 text-sm" />
                    <input type="number" step="0.01" wire:model="securityDeposit" placeholder="{{ __('Deposit ₹') }}" class="rounded-lg border-gray-300 text-sm" />
                    <input type="date" wire:model="availableFrom" class="rounded-lg border-gray-300 text-sm" />
                    <textarea wire:model="description" rows="2" placeholder="{{ __('Flat highlights, furnishing, parking...') }}" class="sm:col-span-3 rounded-lg border-gray-300 text-sm"></textarea>
                    <input type="file" wire:model="photos" multiple accept="image/*" class="text-xs text-gray-600" />
                </div>
                @error('flatId') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('description') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">{{ __('Submit Listing') }}</button>
            </form>
        @endif

        <!-- Listings -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @forelse ($listings as $listing)
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 class="text-base font-bold text-gray-900">
                                {{ $listing->flat->flat_no }} ({{ $listing->flat->block->name }} · {{ $listing->flat->bhk }})
                            </h2>
                            <p class="text-xs text-gray-500">
                                {{ __('Available From') }}: {{ $listing->available_from->format('d M Y') }} · {{ __('Listed by') }} {{ $listing->lister?->name }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if (! $listing->is_approved)
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{{ __('Pending Approval') }}</span>
                            @endif
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $listing->status->value === 'rented' ? 'bg-gray-100 text-gray-700' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ __($listing->status->label()) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4 text-sm">
                        <p><span class="text-gray-500">{{ __('Rent') }}:</span> <span class="font-bold text-gray-900">₹{{ number_format((float) $listing->rent_amount, 2) }}/mo</span></p>
                        <p><span class="text-gray-500">{{ __('Deposit') }}:</span> <span class="font-semibold text-gray-900">₹{{ number_format((float) $listing->security_deposit, 2) }}</span></p>
                    </div>

                    <p class="text-sm text-gray-700">{{ $listing->description }}</p>

                    <div class="flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">
                        @if ($canManage && ! $listing->is_approved)
                            <button type="button" wire:click="approveListing({{ $listing->id }})" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">
                                {{ __('Approve Listing') }}
                            </button>
                        @endif

                        @if ($listing->is_approved && $listing->status->value !== 'rented')
                            <button type="button" wire:click="openEnquiry({{ $listing->id }})" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white">
                                {{ __('Send Enquiry') }}
                            </button>
                        @endif

                        @if ($canManage || $listing->listed_by === auth()->id())
                            <select wire:change="updateListingStatus({{ $listing->id }}, $event.target.value)" class="rounded-lg border-gray-300 text-xs">
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->value }}" @selected($listing->status->value === $st->value)>{{ __($st->label()) }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    @if ($enquiringListingId === $listing->id)
                        <form wire:submit="submitEnquiry" class="border-t border-gray-100 pt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <input type="text" wire:model="enquiryName" placeholder="{{ __('Name') }}" class="rounded-lg border-gray-300 text-xs" />
                            <input type="email" wire:model="enquiryEmail" placeholder="{{ __('Email') }}" class="rounded-lg border-gray-300 text-xs" />
                            <input type="text" wire:model="enquiryPhone" placeholder="{{ __('Phone') }}" class="rounded-lg border-gray-300 text-xs" />
                            <input type="text" wire:model="enquiryMessage" placeholder="{{ __('Message...') }}" class="sm:col-span-2 rounded-lg border-gray-300 text-xs" />
                            <button type="submit" class="rounded-lg bg-gray-900 px-3 py-1.5 text-xs font-semibold text-white">{{ __('Submit Enquiry') }}</button>
                        </form>
                    @endif

                    @if (($canManage || $listing->listed_by === auth()->id()) && $listing->enquiries->isNotEmpty())
                        <div class="border-t border-gray-100 pt-3 space-y-2">
                            <p class="text-xs font-semibold text-gray-500 uppercase">{{ __('Enquiries') }}</p>
                            @foreach ($listing->enquiries as $enq)
                                <div class="flex items-center justify-between rounded bg-gray-50 p-2.5 text-xs">
                                    <div>
                                        <span class="font-semibold text-gray-900">{{ $enq->name }}</span>
                                        <span class="text-gray-500">({{ $enq->email }} · {{ $enq->phone }})</span>
                                        @if ($enq->message) <div class="text-gray-600">{{ $enq->message }}</div> @endif
                                    </div>
                                    @if ($enq->status === 'converted')
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">{{ __('Converted') }}</span>
                                    @elseif ($listing->status->value !== 'rented')
                                        <button type="button" wire:click="convertToTenant({{ $enq->id }})" class="rounded-lg bg-indigo-600 px-2.5 py-1 font-semibold text-white hover:bg-indigo-700">
                                            {{ __('Convert to Tenant') }}
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">
                    {{ __('No rental listings available.') }}
                </div>
            @endforelse
        </div>
    </div>
</div>
