<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Society Profile') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form wire:submit="save" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-6">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Society Name') }}</label>
                    <input type="text" wire:model="name" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50" />
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Registration Number') }}</label>
                    <input type="text" wire:model="reg_no" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50" />
                    @error('reg_no') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Phone') }}</label>
                    <input type="text" wire:model="phone" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50" />
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Email') }}</label>
                    <input type="email" wire:model="email" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50" />
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Society UPI ID') }}</label>
                    <input type="text" wire:model="upi_id" placeholder="society@upi" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50" />
                    @error('upi_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Society Logo') }}</label>
                    @if ($society->logo_path)
                        <img src="{{ asset('storage/'.$society->logo_path) }}" alt="Society Logo" class="mt-1 mb-2 h-14 w-14 rounded-lg object-cover border" />
                    @endif
                    @if ($canEdit)
                        <input type="file" wire:model="logo" accept="image/*" class="mt-1 block w-full text-sm text-gray-600" />
                    @endif
                    @error('logo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">{{ __('Address') }}</label>
                    <textarea wire:model="address" rows="2" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50"></textarea>
                    @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="border-t border-gray-200 pt-6">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Billing & Late Fee Settings') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Currency') }}</label>
                        <input type="text" wire:model="currency" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm disabled:bg-gray-50" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('FY Start (MM-DD)') }}</label>
                        <input type="text" wire:model="financial_year_start" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm disabled:bg-gray-50" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Billing Day') }}</label>
                        <input type="number" min="1" max="28" wire:model="billing_day" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm disabled:bg-gray-50" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Grace Days') }}</label>
                        <input type="number" min="0" max="60" wire:model="grace_days" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm disabled:bg-gray-50" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600">{{ __('Flat Late Fee') }}</label>
                        <input type="number" step="0.01" min="0" wire:model="late_fee_amount" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm disabled:bg-gray-50" />
                    </div>
                </div>
            </div>

            @if ($canEdit)
                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                        {{ __('Save Settings') }}
                    </button>
                </div>
            @endif
        </form>
    </div>
</div>
