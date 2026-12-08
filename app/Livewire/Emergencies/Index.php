<?php

namespace App\Livewire\Emergencies;

use App\Enums\EmergencyType;
use App\Enums\WorkRequestStatus;
use App\Models\EmergencyContact;
use App\Models\Incident;
use App\Services\Maintenance\WorkRequestService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $location = '';

    public string $description = '';

    // Resolve incident modal/inline
    public ?int $resolvingIncidentId = null;

    public string $actionTaken = '';

    // Add emergency contact (Admin/Staff)
    public string $contactName = '';

    public string $contactType = 'electrician';

    public string $contactPhone = '';

    public function triggerOneTap(string $type, WorkRequestService $service): void
    {
        abort_unless(Auth::user()->can('emergencies.trigger'), 403);

        $emergencyType = EmergencyType::from($type);
        $loc = trim($this->location) !== '' ? $this->location : __('Society Premises');
        $desc = trim($this->description) !== '' ? $this->description : __('One-tap emergency alert triggered.');

        $service->triggerEmergency(Auth::user(), $emergencyType, $loc, $desc);

        $this->reset(['location', 'description']);
        session()->flash('status', __('EMERGENCY ALERT SENT to Society Admin and Maintenance Staff!'));
    }

    public function acknowledge(int $incidentId): void
    {
        abort_unless(Auth::user()->can('emergencies.manage'), 403);

        $incident = Incident::query()->findOrFail($incidentId);
        $incident->update([
            'acknowledged_at' => $incident->acknowledged_at ?? now(),
            'acknowledged_by' => $incident->acknowledged_by ?? Auth::id(),
        ]);

        session()->flash('status', __('Incident acknowledged.'));
    }

    public function openResolve(int $incidentId): void
    {
        abort_unless(Auth::user()->can('emergencies.manage'), 403);
        $this->resolvingIncidentId = $incidentId;
        $this->actionTaken = '';
    }

    public function resolveIncident(): void
    {
        abort_unless(Auth::user()->can('emergencies.manage'), 403);

        $validated = $this->validate([
            'resolvingIncidentId' => ['required', 'exists:incidents,id'],
            'actionTaken' => ['required', 'string', 'max:2000'],
        ]);

        $incident = Incident::query()->findOrFail($validated['resolvingIncidentId']);
        $incident->update([
            'acknowledged_at' => $incident->acknowledged_at ?? now(),
            'acknowledged_by' => $incident->acknowledged_by ?? Auth::id(),
            'action_taken' => $validated['actionTaken'],
            'resolved_at' => now(),
        ]);

        if ($incident->workRequest) {
            $incident->workRequest->update([
                'status' => WorkRequestStatus::Completed,
                'completed_at' => now(),
            ]);
        }

        $this->reset(['resolvingIncidentId', 'actionTaken']);
        session()->flash('status', __('Incident resolved.'));
    }

    public function addContact(): void
    {
        abort_unless(Auth::user()->can('emergencies.manage'), 403);

        $validated = $this->validate([
            'contactName' => ['required', 'string', 'max:100'],
            'contactType' => ['required', Rule::in(['fire', 'police', 'ambulance', 'electrician', 'plumber', 'lift_vendor', 'security'])],
            'contactPhone' => ['required', 'string', 'max:20'],
        ]);

        EmergencyContact::query()->create([
            'name' => $validated['contactName'],
            'type' => $validated['contactType'],
            'phone' => $validated['contactPhone'],
            'is_active' => true,
        ]);

        $this->reset(['contactName', 'contactPhone']);
        session()->flash('status', __('Emergency contact added.'));
    }

    public function render()
    {
        return view('livewire.emergencies.index', [
            'emergencyTypes' => EmergencyType::cases(),
            'contacts' => EmergencyContact::query()->where('is_active', true)->orderBy('type')->get(),
            'incidents' => Incident::query()->with(['reporter', 'acknowledger'])->orderByDesc('occurred_at')->limit(25)->get(),
            'canManage' => Auth::user()->can('emergencies.manage'),
        ]);
    }
}
