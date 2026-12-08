<?php

namespace App\Livewire\AuditLogs;

use App\Models\AuditLog;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $modelFilter = '';

    public string $actionFilter = '';

    public function updatedModelFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActionFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($this->modelFilter !== '', fn ($q) => $q->where('model', $this->modelFilter))
            ->when($this->actionFilter !== '', fn ($q) => $q->where('action', $this->actionFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        $models = AuditLog::query()->distinct()->orderBy('model')->pluck('model');

        return view('livewire.audit-logs.index', [
            'logs' => $logs,
            'models' => $models,
        ]);
    }
}
