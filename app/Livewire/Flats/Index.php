<?php

namespace App\Livewire\Flats;

use App\Enums\BillTo;
use App\Enums\OccupancyStatus;
use App\Models\Block;
use App\Models\Flat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $blockFilter = '';

    public string $bhkFilter = '';

    public string $statusFilter = '';

    // Block form
    public string $newBlockName = '';

    // Flat modal/form
    public bool $showFlatForm = false;

    public ?int $editingFlatId = null;

    public ?int $block_id = null;

    public int $floor = 1;

    public string $flat_no = '';

    public int $area_sqft = 1000;

    public string $bhk = '2BHK';

    public string $occupancy_status = 'vacant';

    public string $bill_to = 'owner';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedBlockFilter(): void
    {
        $this->resetPage();
    }

    public function updatedBhkFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function createBlock(): void
    {
        Gate::authorize('create', Block::class);

        $validated = $this->validate([
            'newBlockName' => ['required', 'string', 'max:100', 'unique:blocks,name'],
        ]);

        Block::query()->create(['name' => $validated['newBlockName']]);
        $this->reset('newBlockName');
        session()->flash('status', __('Block added.'));
    }

    public function deleteBlock(int $blockId): void
    {
        $block = Block::query()->withCount('flats')->findOrFail($blockId);
        Gate::authorize('delete', $block);

        if ($block->flats_count > 0) {
            $this->addError('newBlockName', __('Cannot delete a block that still has flats.'));

            return;
        }

        $block->delete();
        session()->flash('status', __('Block deleted.'));
    }

    public function openCreateFlat(): void
    {
        Gate::authorize('create', Flat::class);

        $this->reset(['editingFlatId', 'flat_no']);
        $this->block_id = Block::query()->value('id');
        $this->floor = 1;
        $this->area_sqft = 1000;
        $this->bhk = '2BHK';
        $this->occupancy_status = OccupancyStatus::Vacant->value;
        $this->bill_to = BillTo::Owner->value;
        $this->showFlatForm = true;
    }

    public function openEditFlat(int $flatId): void
    {
        $flat = Flat::query()->findOrFail($flatId);
        Gate::authorize('update', $flat);

        $this->editingFlatId = $flat->id;
        $this->block_id = $flat->block_id;
        $this->floor = $flat->floor;
        $this->flat_no = $flat->flat_no;
        $this->area_sqft = $flat->area_sqft;
        $this->bhk = $flat->bhk;
        $this->occupancy_status = $flat->occupancy_status->value;
        $this->bill_to = $flat->bill_to->value;
        $this->showFlatForm = true;
    }

    public function saveFlat(): void
    {
        if ($this->editingFlatId) {
            $flat = Flat::query()->findOrFail($this->editingFlatId);
            Gate::authorize('update', $flat);
        } else {
            Gate::authorize('create', Flat::class);
        }

        $validated = $this->validate([
            'block_id' => ['required', 'exists:blocks,id'],
            'floor' => ['required', 'integer', 'min:0', 'max:100'],
            'flat_no' => [
                'required',
                'string',
                'max:30',
                Rule::unique('flats', 'flat_no')
                    ->where('block_id', $this->block_id)
                    ->ignore($this->editingFlatId),
            ],
            'area_sqft' => ['required', 'integer', 'min:100', 'max:50000'],
            'bhk' => ['required', 'string', 'max:20'],
            'occupancy_status' => ['required', Rule::enum(OccupancyStatus::class)],
            'bill_to' => ['required', Rule::enum(BillTo::class)],
        ]);

        if ($validated['occupancy_status'] !== OccupancyStatus::TenantOccupied->value) {
            $validated['bill_to'] = BillTo::Owner->value;
        }

        if ($this->editingFlatId) {
            Flat::query()->findOrFail($this->editingFlatId)->update($validated);
            session()->flash('status', __('Flat updated.'));
        } else {
            Flat::query()->create($validated);
            session()->flash('status', __('Flat created.'));
        }

        $this->showFlatForm = false;
    }

    public function render()
    {
        $blocks = Block::query()->withCount('flats')->orderBy('name')->get();

        $flats = Flat::query()
            ->with(['block', 'currentOwner.user', 'activeTenant.user'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where('flat_no', 'like', $term);
            })
            ->when($this->blockFilter !== '', fn ($q) => $q->where('block_id', $this->blockFilter))
            ->when($this->bhkFilter !== '', fn ($q) => $q->where('bhk', $this->bhkFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('occupancy_status', $this->statusFilter))
            ->orderBy('block_id')
            ->orderBy('floor')
            ->orderBy('flat_no')
            ->paginate(12);

        return view('livewire.flats.index', [
            'blocks' => $blocks,
            'flats' => $flats,
            'canManage' => Auth::user()->can('flats.manage'),
            'statuses' => OccupancyStatus::cases(),
            'billToOptions' => BillTo::cases(),
        ]);
    }
}
