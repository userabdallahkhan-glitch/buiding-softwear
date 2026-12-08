<?php

namespace App\Notifications;

use App\Models\Incident;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmergencyAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Incident $incident,
        public readonly bool $isEscalation = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $prefix = $this->isEscalation ? '[ESCALATED EMERGENCY]' : '[EMERGENCY ALERT]';

        return (new MailMessage)
            ->subject("{$prefix} {$this->incident->type->label()} at {$this->incident->location}")
            ->line($this->incident->description)
            ->line(__('Occurred at: :time', ['time' => $this->incident->occurred_at->format('d M Y H:i')]))
            ->action(__('Open Emergencies'), route('modules.emergencies'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'type' => $this->incident->type->value,
            'location' => $this->incident->location,
            'is_escalation' => $this->isEscalation,
        ];
    }
}
