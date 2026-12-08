<?php

namespace App\Services\Maintenance;

use App\Enums\EmergencyType;
use App\Enums\TransactionType;
use App\Enums\WorkRequestCategory;
use App\Enums\WorkRequestPriority;
use App\Enums\WorkRequestStatus;
use App\Models\Incident;
use App\Models\IncomeExpenseHead;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WorkRequest;
use App\Notifications\EmergencyAlertNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class WorkRequestService
{
    public function createRequest(
        User $raiser,
        WorkRequestCategory $category,
        string $location,
        string $description,
        WorkRequestPriority $priority = WorkRequestPriority::Medium,
        ?string $photoPath = null,
        bool $isEmergency = false,
    ): WorkRequest {
        return DB::transaction(function () use ($raiser, $category, $location, $description, $priority, $photoPath, $isEmergency) {
            return WorkRequest::query()->create([
                'request_no' => $this->nextRequestNumber(),
                'raised_by' => $raiser->id,
                'category' => $category,
                'location' => $location,
                'description' => $description,
                'photo_path' => $photoPath,
                'priority' => $isEmergency ? WorkRequestPriority::Critical : $priority,
                'status' => WorkRequestStatus::Submitted,
                'is_emergency' => $isEmergency,
            ]);
        });
    }

    public function triggerEmergency(
        User $reporter,
        EmergencyType $type,
        string $location,
        string $description,
    ): Incident {
        $incident = DB::transaction(function () use ($reporter, $type, $location, $description) {
            $workRequest = $this->createRequest(
                raiser: $reporter,
                category: WorkRequestCategory::Emergency,
                location: $location,
                description: "[{$type->label()}] {$description}",
                priority: WorkRequestPriority::Critical,
                isEmergency: true,
            );

            return Incident::query()->create([
                'work_request_id' => $workRequest->id,
                'reported_by' => $reporter->id,
                'type' => $type,
                'location' => $location,
                'description' => $description,
                'occurred_at' => now(),
            ]);
        });

        $recipients = User::query()
            ->where('is_active', true)
            ->role(['Society Admin', 'Maintenance Staff'])
            ->get();

        Notification::send($recipients, new EmergencyAlertNotification($incident));

        return $incident;
    }

    public function linkToExpense(WorkRequest $workRequest, float $amount, User $actor): Transaction
    {
        return DB::transaction(function () use ($workRequest, $amount, $actor) {
            $head = IncomeExpenseHead::query()->firstOrCreate(
                ['type' => TransactionType::Expense->value, 'name' => 'Repairs & Maintenance'],
                ['is_system' => false, 'is_active' => true]
            );

            $tx = Transaction::query()->create([
                'head_id' => $head->id,
                'vendor_id' => $workRequest->assigned_vendor_id,
                'type' => TransactionType::Expense,
                'amount' => number_format($amount, 2, '.', ''),
                'transaction_date' => now()->toDateString(),
                'description' => "Work Request {$workRequest->request_no}: {$workRequest->location}",
                'reference' => $workRequest->request_no,
                'recorded_by' => $actor->id,
            ]);

            $workRequest->update([
                'actual_cost' => number_format($amount, 2, '.', ''),
                'transaction_id' => $tx->id,
            ]);

            return $tx;
        });
    }

    protected function nextRequestNumber(): string
    {
        $month = now()->format('Ym');
        $seq = WorkRequest::query()->where('request_no', 'like', "WR-{$month}-%")->count() + 1;

        while (WorkRequest::query()->where('request_no', sprintf('WR-%s-%04d', $month, $seq))->exists()) {
            $seq++;
        }

        return sprintf('WR-%s-%04d', $month, $seq);
    }
}
