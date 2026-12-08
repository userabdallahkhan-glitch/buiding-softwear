<div>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-900">{{ __('Audit Logs') }}</h1>
    </x-slot>

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-2">
            <select wire:model.live="modelFilter" class="rounded-lg border-gray-300 text-sm">
                <option value="">{{ __('All Models') }}</option>
                @foreach ($models as $m)
                    <option value="{{ $m }}">{{ $m }}</option>
                @endforeach
            </select>
            <select wire:model.live="actionFilter" class="rounded-lg border-gray-300 text-sm">
                <option value="">{{ __('All Actions') }}</option>
                <option value="created">created</option>
                <option value="updated">updated</option>
                <option value="deleted">deleted</option>
            </select>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Time') }}</th>
                            <th class="px-4 py-3">{{ __('User') }}</th>
                            <th class="px-4 py-3">{{ __('Action') }}</th>
                            <th class="px-4 py-3">{{ __('Model') }}</th>
                            <th class="px-4 py-3">{{ __('Changes') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="px-4 py-3 text-xs text-gray-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $log->user?->name ?? 'System' }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-800">{{ $log->action }}</span>
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $log->model }} #{{ $log->model_id }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 max-w-md truncate">
                                    {{ $log->changes ? json_encode($log->changes) : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">{{ __('No audit logs recorded yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-3">{{ $logs->links() }}</div>
        </div>
    </div>
</div>
