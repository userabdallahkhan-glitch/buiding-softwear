<?php

namespace App\Livewire\Billing;

use App\Enums\ChargeCalcType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMode;
use App\Models\ChargeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Billing\InvoiceGeneratorService;
use App\Services\Billing\PaymentService;
use Illuminate\Support\Facades\Artisan;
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

    public string $billingMonth = '';

    public string $monthFilter = '';

    public string $statusFilter = '';

    public string $search = '';

    // Charge type form
    public bool $showChargeForm = false;

    public string $chargeName = '';

    public string $chargeCalcType = 'by_bhk';

    public float $chargeAmount = 0;

    public float $rate1Bhk = 1500;

    public float $rate2Bhk = 2200;

    public float $rate3Bhk = 3000;

    public float $rate4Bhk = 4000;

    // Record payment form
    public ?int $payingInvoiceId = null;

    public float $paymentAmount = 0;

    public string $paymentMode = 'cash';

    public string $paymentReference = '';

    public string $paymentPaidOn = '';

    public string $paymentNotes = '';

    public function mount(): void
    {
        $this->billingMonth = now()->format('Y-m');
        $this->paymentPaidOn = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMonthFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function saveChargeType(): void
    {
        Gate::authorize('create', Invoice::class);

        $validated = $this->validate([
            'chargeName' => ['required', 'string', 'max:100'],
            'chargeCalcType' => ['required', Rule::enum(ChargeCalcType::class)],
            'chargeAmount' => ['required', 'numeric', 'min:0'],
            'rate1Bhk' => ['required', 'numeric', 'min:0'],
            'rate2Bhk' => ['required', 'numeric', 'min:0'],
            'rate3Bhk' => ['required', 'numeric', 'min:0'],
            'rate4Bhk' => ['required', 'numeric', 'min:0'],
        ]);

        ChargeType::query()->create([
            'name' => $validated['chargeName'],
            'calc_type' => $validated['chargeCalcType'],
            'amount' => $validated['chargeAmount'],
            'bhk_rates' => $validated['chargeCalcType'] === ChargeCalcType::ByBhk->value ? [
                '1BHK' => (float) $validated['rate1Bhk'],
                '2BHK' => (float) $validated['rate2Bhk'],
                '3BHK' => (float) $validated['rate3Bhk'],
                '4BHK' => (float) $validated['rate4Bhk'],
            ] : null,
            'is_recurring' => true,
            'is_active' => true,
        ]);

        $this->reset(['chargeName', 'showChargeForm']);
        session()->flash('status', __('Charge type added.'));
    }

    public function generateInvoices(InvoiceGeneratorService $generator): void
    {
        Gate::authorize('create', Invoice::class);

        $this->validate([
            'billingMonth' => ['required', 'date_format:Y-m'],
        ]);

        $count = $generator->generateForMonth($this->billingMonth);
        session()->flash('status', __('Generated :count invoice(s) for :month.', ['count' => $count, 'month' => $this->billingMonth]));
    }

    public function applyLateFees(InvoiceGeneratorService $generator): void
    {
        Gate::authorize('create', Invoice::class);

        $count = $generator->applyLateFees();
        session()->flash('status', __('Applied late fee to :count overdue invoice(s).', ['count' => $count]));
    }

    public function sendDueReminders(): void
    {
        Gate::authorize('create', Invoice::class);

        Artisan::call('invoices:send-reminders');
        session()->flash('status', __('Due reminders queued for overdue invoices.'));
    }

    public function openPaymentForm(int $invoiceId): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        Gate::authorize('create', Payment::class);

        $this->payingInvoiceId = $invoice->id;
        $this->paymentAmount = $invoice->balanceDue();
        $this->paymentMode = PaymentMode::Cash->value;
        $this->paymentReference = '';
        $this->paymentPaidOn = now()->toDateString();
        $this->paymentNotes = '';
    }

    public function recordPayment(PaymentService $paymentService): void
    {
        Gate::authorize('create', Payment::class);

        $validated = $this->validate([
            'payingInvoiceId' => ['required', 'exists:invoices,id'],
            'paymentAmount' => ['required', 'numeric', 'min:0.01'],
            'paymentMode' => ['required', Rule::in(['cash', 'upi', 'bank_transfer', 'cheque'])],
            'paymentReference' => ['nullable', 'string', 'max:120'],
            'paymentPaidOn' => ['required', 'date'],
            'paymentNotes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = Invoice::query()->findOrFail($validated['payingInvoiceId']);

        $paymentService->recordApprovedPayment(
            invoice: $invoice,
            amount: (float) $validated['paymentAmount'],
            mode: PaymentMode::from($validated['paymentMode']),
            recordedBy: Auth::user(),
            reference: $validated['paymentReference'] ?: null,
            paidOn: $validated['paymentPaidOn'],
            notes: $validated['paymentNotes'] ?: null,
        );

        $this->reset(['payingInvoiceId', 'paymentReference', 'paymentNotes']);
        session()->flash('status', __('Payment recorded and receipt generated.'));
    }

    public function render()
    {
        $chargeTypes = ChargeType::query()->where('is_active', true)->orderBy('name')->get();

        $invoices = Invoice::query()
            ->with(['flat.block', 'billedToUser'])
            ->when($this->monthFilter !== '', fn ($q) => $q->where('billing_month', $this->monthFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('invoice_no', 'like', $term)
                        ->orWhereHas('flat', fn ($fq) => $fq->where('flat_no', 'like', $term));
                });
            })
            ->orderByDesc('billing_month')
            ->orderBy('flat_id')
            ->paginate(15);

        $allInvoices = Invoice::query()->get(['total', 'paid', 'due_date', 'status']);
        $totalBilled = (float) $allInvoices->sum('total');
        $totalCollected = (float) $allInvoices->sum('paid');
        $totalPending = max(0, $totalBilled - $totalCollected);

        $ageing = ['0_30' => 0.0, '31_60' => 0.0, '61_plus' => 0.0];
        foreach ($allInvoices as $inv) {
            $due = max(0, (float) $inv->total - (float) $inv->paid);
            if ($due <= 0 || ! $inv->due_date->isPast()) {
                continue;
            }
            $days = $inv->due_date->diffInDays(now());
            if ($days <= 30) {
                $ageing['0_30'] += $due;
            } elseif ($days <= 60) {
                $ageing['31_60'] += $due;
            } else {
                $ageing['61_plus'] += $due;
            }
        }

        return view('livewire.billing.index', [
            'chargeTypes' => $chargeTypes,
            'invoices' => $invoices,
            'totalBilled' => $totalBilled,
            'totalCollected' => $totalCollected,
            'totalPending' => $totalPending,
            'ageing' => $ageing,
            'canManage' => Auth::user()->can('billing.manage'),
            'statuses' => InvoiceStatus::cases(),
        ]);
    }
}
