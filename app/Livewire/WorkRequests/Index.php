<?php

namespace App\Livewire\WorkRequests;

use App\Enums\WorkRequestCategory;
use App\Enums\WorkRequestPriority;
use App\Enums\WorkRequestStatus;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkRequest;
use App\Notifications\WorkRequestStatusNotification;
use App\Services\Maintenance\WorkRequestService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    public string $statusFilter = '';

    public string $priorityFilter = '';

    public string $search = '';

    // Create request
    public bool $showCreateForm = false;

    public string $category = 'plumbing';

    public string $location = '';

    public string $description = '';

    public string $priority = 'medium';

    public $photo;

    // Manage selected request
    public ?int $selectedId = null;

    public string $editStatus = 'submitted';

    public string $editPriority = 'medium';

    public ?int $assignedUserId = null;

    public ?int $assignedVendorId = null;

    public ?float $costEstimate = null;

    public ?float $expenseAmount = null;

    public string $commentBody = '';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function createRequest(WorkRequestService $service): void
    {
        Gate::authorize('create', WorkRequest::class);

        $validated = $this->validate([
            'category' => ['required', Rule::enum(WorkRequestCategory::class)],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', Rule::enum(WorkRequestPriority::class)],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $photoPath = $this->photo ? $this->photo->store('work-requests', 'public') : null;

        $service->createRequest(
            raiser: Auth::user(),
            category: WorkRequestCategory::from($validated['category']),
            location: $validated['location'],
            description: $validated['description'],
            priority: WorkRequestPriority::from($validated['priority']),
            photoPath: $photoPath,
        );

        $this->reset(['location', 'description', 'photo', 'showCreateForm']);
        session()->flash('status', __('Work request submitted.'));
    }

    public function selectRequest(int $id): void
    {
        $wr = WorkRequest::query()->findOrFail($id);
        $this->selectedId = $wr->id;
        $this->editStatus = $wr->status->value;
        $this->editPriority = $wr->priority->value;
        $this->assignedUserId = $wr->assigned_to_user_id;
        $this->assignedVendorId = $wr->assigned_vendor_id;
        $this->costEstimate = $wr->cost_estimate ? (float) $wr->cost_estimate : null;
        $this->expenseAmount = $wr->actual_cost ? (float) $wr->actual_cost : ($wr->cost_estimate ? (float) $wr->cost_estimate : null);
    }

    public function updateRequest(): void
    {
        $wr = WorkRequest::query()->findOrFail($this->selectedId);
        Gate::authorize('update', $wr);

        $validated = $this->validate([
            'editStatus' => ['required', Rule::enum(WorkRequestStatus::class)],
            'editPriority' => ['required', Rule::enum(WorkRequestPriority::class)],
            'assignedUserId' => ['nullable', 'exists:users,id'],
            'assignedVendorId' => ['nullable', 'exists:vendors,id'],
            'costEstimate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $statusChanged = $wr->status->value !== $validated['editStatus'];

        $wr->update([
            'status' => WorkRequestStatus::from($validated['editStatus']),
            'priority' => WorkRequestPriority::from($validated['editPriority']),
            'assigned_to_user_id' => $validated['assignedUserId'] ?: null,
            'assigned_vendor_id' => $validated['assignedVendorId'] ?: null,
            'cost_estimate' => $validated['costEstimate'],
            'completed_at' => in_array($validated['editStatus'], ['completed', 'closed'], true)
                ? ($wr->completed_at ?? now())
                : null,
        ]);

        if ($statusChanged && $wr->raiser) {
            $wr->raiser->notify(new WorkRequestStatusNotification($wr->fresh()));
        }

        session()->flash('status', __('Work request updated.'));
    }

    public function addComment(): void
    {
        $wr = WorkRequest::query()->findOrFail($this->selectedId);

        $validated = $this->validate([
            'commentBody' => ['required', 'string', 'max:1000'],
        ]);

        $wr->comments()->create([
            'user_id' => Auth::id(),
            'body' => $validated['commentBody'],
        ]);

        $this->reset('commentBody');
    }

    public function linkExpense(WorkRequestService $service): void
    {
        $wr = WorkRequest::query()->findOrFail($this->selectedId);
        Gate::authorize('update', $wr);

        if ($wr->transaction_id) {
            return;
        }

        $validated = $this->validate([
            'expenseAmount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $service->linkToExpense($wr, (float) $validated['expenseAmount'], Auth::user());
        session()->flash('status', __('Completed work linked to Income & Expense ledger.'));
    }

    public function render()
    {
        $requests = WorkRequest::query()
            ->with(['raiser', 'assignedUser', 'assignedVendor', 'comments.user'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->priorityFilter !== '', fn ($q) => $q->where('priority', $this->priorityFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('request_no', 'like', $term)
                        ->orWhere('location', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->orderByDesc('is_emergency')
            ->orderByDesc('created_at')
            ->paginate(12);

        $selected = $this->selectedId
            ? WorkRequest::query()->with(['raiser', 'assignedUser', 'assignedVendor', 'comments.user'])->find($this->selectedId)
            : null;

        return view('livewire.work-requests.index', [
            'requests' => $requests,
            'selected' => $selected,
            'staffUsers' => User::query()->where('is_active', true)->role(['Maintenance Staff', 'Society Admin'])->orderBy('name')->get(),
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(),
            'categories' => WorkRequestCategory::cases(),
            'priorities' => WorkRequestPriority::cases(),
            'statuses' => WorkRequestStatus::cases(),
        ]);
    }
}
