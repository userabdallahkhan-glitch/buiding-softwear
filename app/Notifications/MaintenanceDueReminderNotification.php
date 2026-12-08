<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaintenanceDueReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Invoice $invoice
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $due = number_format($this->invoice->balanceDue(), 2);

        return (new MailMessage)
            ->subject(__('Maintenance Due Reminder: :invoice', ['invoice' => $this->invoice->invoice_no]))
            ->line(__('Flat :flat has an overdue maintenance balance of ₹:amount for :month.', [
                'flat' => $this->invoice->flat->flat_no,
                'amount' => $due,
                'month' => $this->invoice->billing_month,
            ]))
            ->action(__('View My Dues'), route('modules.my-dues'))
            ->line(__('Please pay via UPI QR or contact the Treasurer.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'invoice_no' => $this->invoice->invoice_no,
            'flat_no' => $this->invoice->flat->flat_no,
            'billing_month' => $this->invoice->billing_month,
            'balance_due' => $this->invoice->balanceDue(),
        ];
    }
}
