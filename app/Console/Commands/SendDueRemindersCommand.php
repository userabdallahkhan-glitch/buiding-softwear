<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Notifications\MaintenanceDueReminderNotification;
use Illuminate\Console\Command;

class SendDueRemindersCommand extends Command
{
    protected $signature = 'invoices:send-reminders';

    protected $description = 'Queue due reminder notifications for unpaid/overdue invoices';

    public function handle(): int
    {
        $invoices = Invoice::query()
            ->with(['flat', 'billedToUser'])
            ->whereIn('status', [
                InvoiceStatus::Unpaid->value,
                InvoiceStatus::Partial->value,
                InvoiceStatus::Overdue->value,
            ])
            ->whereDate('due_date', '<=', now()->toDateString())
            ->whereNotNull('billed_to_user_id')
            ->get();

        $sent = 0;

        foreach ($invoices as $invoice) {
            if ($invoice->billedToUser && $invoice->balanceDue() > 0) {
                $invoice->billedToUser->notify(new MaintenanceDueReminderNotification($invoice));
                $sent++;
            }
        }

        $this->info("Queued {$sent} due reminder(s).");

        return self::SUCCESS;
    }
}
