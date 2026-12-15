<?php

namespace App\Livewire\Water;

use App\Enums\WaterSource;
use App\Enums\WorkRequestCategory;
use App\Enums\WorkRequestPriority;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WaterLog;
use App\Models\WaterSchedule;
use App\Models\WaterTanker;
use App\Notifications\WaterScheduleChangedNotification;
use App\Services\Maintenance\WorkRequestService;
use App\Services\Water\WaterSupplyService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    // Schedule form
    public ?int $editingScheduleId = null;

    public string $scheduleSource = 'municipal';

    public string $slotName = '';

    public string $startTime = '07:00';

    public string $endTime = '09:00';

    public string $scheduleNotes = '';

    public bool $notifyResidents = true;

    // Tank & pump log form
    public string $logSource = 'borewell';

    public string $tankName = 'Overhead Tank A';

    public int $tankLevel = 80;

    public string $pumpOn = '';

    public string $pumpOff = '';

    public string $logNotes = '';

    // Tanker order form
    public ?int $tankerVendorId = null;

    public int $quantityLitres = 10000;

    public float $tankerCost = 1200;

    public string $orderedOn = '';

    public string $tankerNotes = '';

    // Water complaint form
    public string $complaintType = 'No Water';

    public string $complaintLocation = '';

    public string $complaintDescription = '';

    public function mount(): void
    {
        $this->orderedOn = now()->toDateString();
        $this->tankerVendorId = Vendor::query()->where('service', 'like', '%Water%')->value('id');
    }

    public function editSchedule(int $scheduleId): void
    {
        abort_unless(Auth::user()->can('water.manage'), 403);

        $schedule = WaterSchedule::query()->findOrFail($scheduleId);

        $this->editingScheduleId = $schedule->id;
        $this->scheduleSource = $schedule->source->value;
        $this->slotName = $schedule->slot_name;
        $this->startTime = substr((string) $schedule->start_time, 0, 5);
        $this->endTime = substr((string) $schedule->end_time, 0, 5);
        $this->scheduleNotes = (string) ($schedule->notes ?? '');
        $this->resetValidation();
    }

    public function cancelEditSchedule(): void
    {
        $this->editingScheduleId = null;
        $this->scheduleSource = 'municipal';
        $this->slotName = '';
        $this->startTime = '07:00';
        $this->endTime = '09:00';
        $this->scheduleNotes = '';
        $this->resetValidation();
    }

    public function saveSchedule(): void
    {
        abort_unless(Auth::user()->can('water.manage'), 403);

        $validated = $this->validate([
            'scheduleSource' => ['required', Rule::enum(WaterSource::class)],
            'slotName' => ['required', 'string', 'max:100'],
            'startTime' => ['required', 'string', 'max:10'],
            'endTime' => ['required', 'string', 'max:10'],
            'scheduleNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'source' => WaterSource::from($validated['scheduleSource']),
            'slot_name' => $validated['slotName'],
            'start_time' => $validated['startTime'],
            'end_time' => $validated['endTime'],
            'notes' => $validated['scheduleNotes'] ?: null,
            'is_active' => true,
        ];

        $isUpdating = $this->editingScheduleId !== null;
        if ($isUpdating) {
            $schedule = WaterSchedule::query()->findOrFail($this->editingScheduleId);
            $schedule->update($payload);
        } else {
            $schedule = WaterSchedule::query()->create($payload);
        }

        if ($this->notifyResidents) {
            $residents = User::query()->where('is_active', true)->role(['Owner', 'Tenant'])->get();
            Notification::send($residents, new WaterScheduleChangedNotification($schedule));
        }

        $this->cancelEditSchedule();
        session()->flash('status', $isUpdating ? __('Water supply schedule updated.') : __('Water supply schedule saved.'));
    }

    public function deleteSchedule(int $scheduleId): void
    {
        abort_unless(Auth::user()->can('water.manage'), 403);

        WaterSchedule::query()->findOrFail($scheduleId)->delete();

        if ($this->editingScheduleId === $scheduleId) {
            $this->cancelEditSchedule();
        }

        session()->flash('status', __('Water supply schedule deleted.'));
    }

    public function saveLog(): void
    {
        abort_unless(Auth::user()->can('water.manage'), 403);

        $validated = $this->validate([
            'logSource' => ['required', Rule::enum(WaterSource::class)],
            'tankName' => ['required', 'string', 'max:80'],
            'tankLevel' => ['required', 'integer', 'min:0', 'max:100'],
            'pumpOn' => ['nullable', 'date'],
            'pumpOff' => ['nullable', 'date'],
            'logNotes' => ['nullable', 'string', 'max:255'],
        ]);

        WaterLog::query()->create([
            'source' => WaterSource::from($validated['logSource']),
            'tank_name' => $validated['tankName'],
            'tank_level' => $validated['tankLevel'],
            'pump_on' => $validated['pumpOn'] ?: null,
            'pump_off' => $validated['pumpOff'] ?: null,
            'operator_id' => Auth::id(),
            'notes' => $validated['logNotes'] ?: null,
        ]);

        $this->reset(['pumpOn', 'pumpOff', 'logNotes']);
        session()->flash('status', __('Tank & pump log recorded.'));
    }

    public function saveTankerOrder(WaterSupplyService $service): void
    {
        abort_unless(Auth::user()->can('water.manage'), 403);

        $validated = $this->validate([
            'tankerVendorId' => ['nullable', 'exists:vendors,id'],
            'quantityLitres' => ['required', 'integer', 'min:500'],
            'tankerCost' => ['required', 'numeric', 'min:1'],
            'orderedOn' => ['required', 'date'],
            'tankerNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $service->recordTankerOrder(
            vendorId: $validated['tankerVendorId'] ?: null,
            quantityLitres: (int) $validated['quantityLitres'],
            cost: (float) $validated['tankerCost'],
            orderedOn: $validated['orderedOn'],
            actor: Auth::user(),
            notes: $validated['tankerNotes'] ?: null,
        );

        $this->reset('tankerNotes');
        session()->flash('status', __('Tanker order recorded and posted to Expenses.'));
    }

    public function submitWaterComplaint(WorkRequestService $service): void
    {
        $validated = $this->validate([
            'complaintType' => ['required', 'string', 'max:50'],
            'complaintLocation' => ['required', 'string', 'max:255'],
            'complaintDescription' => ['required', 'string', 'max:1000'],
        ]);

        $service->createRequest(
            raiser: Auth::user(),
            category: WorkRequestCategory::Water,
            location: $validated['complaintLocation'],
            description: "[{$validated['complaintType']}] {$validated['complaintDescription']}",
            priority: WorkRequestPriority::High,
        );

        $this->reset(['complaintLocation', 'complaintDescription']);
        session()->flash('status', __('Water complaint submitted to Work Requests.'));
    }

    public function render()
    {
        return view('livewire.water.index', [
            'schedules' => WaterSchedule::query()->where('is_active', true)->orderBy('start_time')->get(),
            'logs' => WaterLog::query()->with('operator')->orderByDesc('created_at')->limit(15)->get(),
            'tankers' => WaterTanker::query()->with('vendor')->orderByDesc('ordered_on')->limit(15)->get(),
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(),
            'sources' => WaterSource::cases(),
            'canManage' => Auth::user()->can('water.manage'),
        ]);
    }
}
