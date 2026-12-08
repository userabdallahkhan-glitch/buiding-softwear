<?php

namespace App\Livewire\Finance;

use App\Enums\TransactionType;
use App\Models\IncomeExpenseHead;
use App\Models\Transaction;
use App\Models\Vendor;
use App\Services\Finance\StatementService;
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

    public string $fromDate = '';

    public string $toDate = '';

    public string $typeFilter = '';

    public string $headFilter = '';

    // Add Transaction form
    public bool $showEntryForm = false;

    public string $entryType = 'expense';

    public ?int $entryHeadId = null;

    public ?int $entryVendorId = null;

    public float $entryAmount = 0;

    public string $entryDate = '';

    public string $entryDescription = '';

    public string $entryReference = '';

    public $entryAttachment;

    // Add Vendor form
    public bool $showVendorForm = false;

    public string $vendorName = '';

    public string $vendorService = '';

    public string $vendorPhone = '';

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->endOfMonth()->toDateString();
        $this->entryDate = now()->toDateString();
        $this->entryHeadId = IncomeExpenseHead::query()
            ->where('type', TransactionType::Expense->value)
            ->value('id');
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedHeadFilter(): void
    {
        $this->resetPage();
    }

    public function updatedEntryType(): void
    {
        $this->entryHeadId = IncomeExpenseHead::query()
            ->where('type', $this->entryType)
            ->value('id');
    }

    public function saveTransaction(): void
    {
        Gate::authorize('create', Transaction::class);

        $validated = $this->validate([
            'entryType' => ['required', Rule::enum(TransactionType::class)],
            'entryHeadId' => ['required', 'exists:income_expense_heads,id'],
            'entryVendorId' => ['nullable', 'exists:vendors,id'],
            'entryAmount' => ['required', 'numeric', 'min:0.01'],
            'entryDate' => ['required', 'date'],
            'entryDescription' => ['required', 'string', 'max:255'],
            'entryReference' => ['nullable', 'string', 'max:120'],
            'entryAttachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $attachmentPath = $this->entryAttachment
            ? $this->entryAttachment->store('finance/attachments', 'public')
            : null;

        Transaction::query()->create([
            'type' => TransactionType::from($validated['entryType']),
            'head_id' => $validated['entryHeadId'],
            'vendor_id' => $validated['entryVendorId'] ?: null,
            'amount' => number_format((float) $validated['entryAmount'], 2, '.', ''),
            'transaction_date' => $validated['entryDate'],
            'description' => $validated['entryDescription'],
            'reference' => $validated['entryReference'] ?: null,
            'attachment_path' => $attachmentPath,
            'recorded_by' => Auth::id(),
        ]);

        $this->reset(['entryAmount', 'entryDescription', 'entryReference', 'entryAttachment', 'entryVendorId', 'showEntryForm']);
        session()->flash('status', __('Transaction recorded.'));
    }

    public function saveVendor(): void
    {
        Gate::authorize('create', Transaction::class);

        $validated = $this->validate([
            'vendorName' => ['required', 'string', 'max:255'],
            'vendorService' => ['required', 'string', 'max:120'],
            'vendorPhone' => ['nullable', 'string', 'max:20'],
        ]);

        Vendor::query()->create([
            'name' => $validated['vendorName'],
            'service' => $validated['vendorService'],
            'phone' => $validated['vendorPhone'] ?: null,
            'is_active' => true,
        ]);

        $this->reset(['vendorName', 'vendorService', 'vendorPhone', 'showVendorForm']);
        session()->flash('status', __('Vendor added.'));
    }

    public function render(StatementService $statementService)
    {
        $from = $this->fromDate ?: null;
        $to = $this->toDate ?: null;
        $type = $this->typeFilter ?: null;
        $headId = $this->headFilter !== '' ? (int) $this->headFilter : null;

        $summary = $statementService->summarize($from, $to, $type, $headId);
        $transactions = $statementService
            ->filteredQuery($from, $to, $type, $headId)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15);

        $heads = IncomeExpenseHead::query()->where('is_active', true)->orderBy('type')->orderBy('name')->get();
        $entryHeads = $heads->where('type', TransactionType::from($this->entryType));

        return view('livewire.finance.index', [
            'summary' => $summary,
            'transactions' => $transactions,
            'heads' => $heads,
            'entryHeads' => $entryHeads,
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(),
            'canManage' => Auth::user()->can('finance.manage'),
        ]);
    }
}
