<?php

namespace App\Livewire\Meters;

use App\Enums\MeterScope;
use App\Enums\MeterType;
use App\Enums\UtilitySplitMethod;
use App\Models\Flat;
use App\Models\Meter;
use App\Models\MeterAssignment;
use App\Models\MeterReading;
use App\Models\UtilityBill;
use App\Services\Meters\UtilityAllocationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    // Add Meter
    public string $meterType = 'electricity';

    public string $meterNo = '';

    public string $meterScope = 'common';

    public string $meterLocation = '';

    // Assign Meter to Flat
    public ?int $assignMeterId = null;

    public ?int $assignFlatId = null;

    public string $assignStartDate = '';

    public float $initialReading = 0;

    public string $assignNotes = '';

    // Record Reading
    public ?int $readingMeterId = null;

    public string $readingDate = '';

    public string $readingMonth = '';

    public float $previousReading = 0;

    public float $currentReading = 0;

    public $readingPhoto;

    // Utility Bill
    public ?int $billMeterId = null;

    public string $billNo = '';

    public string $billMonth = '';

    public float $billAmount = 0;

    public string $billDueDate = '';

    public string $splitMethod = 'equal';

    public function mount(): void
    {
        $this->assignStartDate = now()->toDateString();
        $this->readingDate = now()->toDateString();
        $this->readingMonth = now()->format('Y-m');
        $this->billMonth = now()->format('Y-m');
        $this->billDueDate = now()->addDays(10)->toDateString();
        $this->billMeterId = Meter::query()->where('scope', MeterScope::Common->value)->value('id');
        $this->readingMeterId = Meter::query()->value('id');
        $this->assignFlatId = Flat::query()->value('id');
        $this->prefillPreviousReading();
    }

    public function updatedReadingMeterId(): void
    {
        $this->prefillPreviousReading();
    }

    protected function prefillPreviousReading(): void
    {
        if (! $this->readingMeterId) {
            return;
        }

        $latest = MeterReading::query()
            ->where('meter_id', $this->readingMeterId)
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();

        $this->previousReading = $latest ? (float) $latest->current_reading : 0.0;
    }

    public function createMeter(): void
    {
        abort_unless(Auth::user()->can('meters.manage'), 403);

        $validated = $this->validate([
            'meterType' => ['required', Rule::enum(MeterType::class)],
            'meterNo' => ['required', 'string', 'max:60', 'unique:meters,meter_no'],
            'meterScope' => ['required', Rule::enum(MeterScope::class)],
            'meterLocation' => ['nullable', 'string', 'max:255'],
        ]);

        Meter::query()->create([
            'type' => MeterType::from($validated['meterType']),
            'meter_no' => $validated['meterNo'],
            'scope' => MeterScope::from($validated['meterScope']),
            'location' => $validated['meterLocation'] ?: null,
            'is_active' => true,
        ]);

        $this->reset(['meterNo', 'meterLocation']);
        session()->flash('status', __('Meter added.'));
    }

    public function assignMeter(UtilityAllocationService $service): void
    {
        abort_unless(Auth::user()->can('meters.manage'), 403);

        $validated = $this->validate([
            'assignMeterId' => ['required', 'exists:meters,id'],
            'assignFlatId' => ['required', 'exists:flats,id'],
            'assignStartDate' => ['required', 'date'],
            'initialReading' => ['required', 'numeric', 'min:0'],
            'assignNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $meter = Meter::query()->findOrFail($validated['assignMeterId']);
        $flat = Flat::query()->findOrFail($validated['assignFlatId']);

        $service->assignMeterToFlat(
            meter: $meter,
            flat: $flat,
            startDate: $validated['assignStartDate'],
            initialReading: (float) $validated['initialReading'],
            notes: $validated['assignNotes'] ?: null,
        );

        $this->reset(['assignNotes']);
        session()->flash('status', __('Meter assigned to flat. Previous assignment closed if any.'));
    }

    public function recordReading(): void
    {
        abort_unless(Auth::user()->can('meters.manage'), 403);

        $validated = $this->validate([
            'readingMeterId' => ['required', 'exists:meters,id'],
            'readingDate' => ['required', 'date'],
            'readingMonth' => ['required', 'date_format:Y-m'],
            'previousReading' => ['required', 'numeric', 'min:0'],
            'currentReading' => ['required', 'numeric', 'gte:previousReading'],
            'readingPhoto' => ['nullable', 'image', 'max:4096'],
        ]);

        $units = round((float) $validated['currentReading'] - (float) $validated['previousReading'], 2);
        $photoPath = $this->readingPhoto ? $this->readingPhoto->store('meters/readings', 'public') : null;

        MeterReading::query()->create([
            'meter_id' => $validated['readingMeterId'],
            'reading_date' => $validated['readingDate'],
            'billing_month' => $validated['readingMonth'],
            'previous_reading' => number_format((float) $validated['previousReading'], 2, '.', ''),
            'current_reading' => number_format((float) $validated['currentReading'], 2, '.', ''),
            'units' => number_format($units, 2, '.', ''),
            'photo_path' => $photoPath,
            'recorded_by' => Auth::id(),
        ]);

        $this->previousReading = (float) $validated['currentReading'];
        $this->reset('readingPhoto');
        session()->flash('status', __('Meter reading recorded (:units units).', ['units' => $units]));
    }

    public function createUtilityBill(): void
    {
        abort_unless(Auth::user()->can('meters.manage'), 403);

        $validated = $this->validate([
            'billMeterId' => ['required', 'exists:meters,id'],
            'billNo' => ['required', 'string', 'max:60'],
            'billMonth' => ['required', 'date_format:Y-m'],
            'billAmount' => ['required', 'numeric', 'min:1'],
            'billDueDate' => ['required', 'date'],
            'splitMethod' => ['required', Rule::enum(UtilitySplitMethod::class)],
        ]);

        UtilityBill::query()->create([
            'meter_id' => $validated['billMeterId'],
            'bill_no' => $validated['billNo'],
            'billing_month' => $validated['billMonth'],
            'amount' => number_format((float) $validated['billAmount'], 2, '.', ''),
            'due_date' => $validated['billDueDate'],
            'status' => 'unpaid',
            'split_method' => UtilitySplitMethod::from($validated['splitMethod']),
        ]);

        $this->reset(['billNo', 'billAmount']);
        session()->flash('status', __('Utility bill recorded. Click Allocate & Push to Invoices to split across flats.'));
    }

    public function allocateBill(int $billId, UtilityAllocationService $service): void
    {
        abort_unless(Auth::user()->can('meters.manage'), 403);

        $bill = UtilityBill::query()->findOrFail($billId);

        try {
            $count = $service->allocateAndPushToInvoices($bill);
            session()->flash('status', __('Allocated utility bill across :count flat invoice(s).', ['count' => $count]));
        } catch (InvalidArgumentException $e) {
            $this->addError('allocation', $e->getMessage());
        }
    }

    public function render()
    {
        $meters = Meter::query()->with(['activeAssignment.flat'])->orderBy('scope')->orderBy('meter_no')->get();

        return view('livewire.meters.index', [
            'meters' => $meters,
            'flatMeters' => $meters->where('scope', MeterScope::Flat),
            'flats' => Flat::query()->with('block')->orderBy('flat_no')->get(),
            'assignments' => MeterAssignment::query()->with(['meter', 'flat'])->orderByDesc('start_date')->limit(15)->get(),
            'readings' => MeterReading::query()->with('meter')->orderByDesc('reading_date')->orderByDesc('id')->limit(15)->get(),
            'bills' => UtilityBill::query()->with(['meter', 'allocations'])->orderByDesc('billing_month')->orderByDesc('id')->get(),
            'types' => MeterType::cases(),
            'scopes' => MeterScope::cases(),
            'splitMethods' => UtilitySplitMethod::cases(),
            'canManage' => Auth::user()->can('meters.manage'),
        ]);
    }
}
