<?php

namespace App\Livewire\Resident;

use App\Enums\WorkRequestCategory;
use App\Enums\WorkRequestPriority;
use App\Models\WorkRequest;
use App\Services\Maintenance\WorkRequestService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class MyRequests extends Component
{
    use WithFileUploads;

    public string $category = 'plumbing';

    public string $location = '';

    public string $description = '';

    public string $priority = 'medium';

    public $photo;

    public function submit(WorkRequestService $service): void
    {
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

        $this->reset(['location', 'description', 'photo']);
        session()->flash('status', __('Work request submitted.'));
    }

    public function render()
    {
        $requests = WorkRequest::query()
            ->with(['assignedUser', 'assignedVendor'])
            ->where('raised_by', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        return view('livewire.resident.my-requests', [
            'requests' => $requests,
            'categories' => WorkRequestCategory::cases(),
            'priorities' => WorkRequestPriority::cases(),
        ]);
    }
}
