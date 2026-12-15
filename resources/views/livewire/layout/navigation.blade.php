<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login'), navigate: true);
    }
}; ?>

<header class="flex flex-wrap items-center justify-between gap-x-2 gap-y-2 border-b border-gray-200 bg-white px-3 py-2.5 sm:h-16 sm:flex-nowrap sm:gap-3 sm:px-6 sm:py-0">
    <div class="order-1 flex shrink-0 items-center gap-2 sm:gap-3">
        <button
            type="button"
            @click="sidebarOpen = !sidebarOpen"
            class="shrink-0 rounded-md p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700 sm:p-2 lg:hidden"
            aria-label="Toggle Menu"
        >
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <span class="hidden whitespace-nowrap text-sm font-medium text-gray-600 sm:inline lg:hidden">{{ __('Society Manager') }}</span>
    </div>

    <div class="order-3 w-full min-w-0 sm:order-2 sm:w-56 md:w-64 sm:mr-auto">
        <livewire:global-search />
    </div>

    <div class="order-2 flex shrink-0 items-center gap-1.5 sm:order-3 sm:gap-3">
        <livewire:notification-bell />
        <x-theme-toggle />
        <livewire:language-switcher />

        <x-dropdown align="right" width="48">
            <x-slot name="trigger">
                <button class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-2 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:gap-2 sm:px-3 sm:py-1.5 sm:text-sm">
                    <span class="max-w-[72px] truncate sm:max-w-[160px]" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                    <svg class="h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </x-slot>

            <x-slot name="content">
                <x-dropdown-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-dropdown-link>

                <button wire:click="logout" class="w-full text-start">
                    <x-dropdown-link>
                        {{ __('Log Out') }}
                    </x-dropdown-link>
                </button>
            </x-slot>
        </x-dropdown>
    </div>
</header>
