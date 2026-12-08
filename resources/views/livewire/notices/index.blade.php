<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Notices') }}</h1>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($canManage)
            <form wire:submit="createNotice" class="rounded-xl border border-indigo-200 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Post Announcement') }}</h2>
                <input type="text" wire:model="title" placeholder="{{ __('Notice Title') }}" class="block w-full rounded-lg border-gray-300 text-sm" />
                @error('title') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <textarea wire:model="body" rows="3" placeholder="{{ __('Notice details...') }}" class="block w-full rounded-lg border-gray-300 text-sm"></textarea>
                @error('body') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4 text-xs text-gray-700">
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" wire:model="isPinned" class="rounded border-gray-300 text-indigo-600" />
                            <span>{{ __('Pin to top') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" wire:model="notifyResidents" class="rounded border-gray-300 text-indigo-600" />
                            <span>{{ __('Notify all residents') }}</span>
                        </label>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                        {{ __('Publish Notice') }}
                    </button>
                </div>
            </form>
        @endif

        <div class="space-y-4">
            @forelse ($notices as $notice)
                <div class="rounded-xl border {{ $notice->is_pinned ? 'border-indigo-300 bg-indigo-50/30' : 'border-gray-200 bg-white' }} p-6 shadow-sm space-y-2">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                @if ($notice->is_pinned)
                                    <span class="rounded bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold uppercase text-white">{{ __('Pinned') }}</span>
                                @endif
                                <h3 class="text-base font-bold text-gray-900">{{ $notice->title }}</h3>
                            </div>
                            <p class="text-xs text-gray-500">
                                {{ $notice->author?->name ?? 'Admin' }} · {{ $notice->published_at->format('d M Y, H:i') }}
                            </p>
                        </div>
                        @if ($canManage)
                            <button type="button" wire:click="deleteNotice({{ $notice->id }})" class="text-xs text-red-600 hover:underline">{{ __('Delete') }}</button>
                        @endif
                    </div>
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ $notice->body }}</p>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">
                    {{ __('No notices posted yet.') }}
                </div>
            @endforelse
            {{ $notices->links() }}
        </div>
    </div>
</div>
