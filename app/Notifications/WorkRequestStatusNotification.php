<?php

namespace App\Notifications;

use App\Models\WorkRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkRequestStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly WorkRequest $workRequest
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Work Request :no Updated: :status', [
                'no' => $this->workRequest->request_no,
                'status' => $this->workRequest->status->label(),
            ]))
            ->line(__('Location: :loc', ['loc' => $this->workRequest->location]))
            ->line(__('Current Status: :status', ['status' => $this->workRequest->status->label()]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'work_request_id' => $this->workRequest->id,
            'request_no' => $this->workRequest->request_no,
            'status' => $this->workRequest->status->value,
        ];
    }
}
