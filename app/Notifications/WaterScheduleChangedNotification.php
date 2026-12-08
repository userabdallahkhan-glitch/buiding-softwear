<?php

namespace App\Notifications;

use App\Models\WaterSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaterScheduleChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly WaterSchedule $schedule
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Water Supply Schedule Updated: :slot', ['slot' => $this->schedule->slot_name]))
            ->line(__('Source: :source', ['source' => $this->schedule->source->label()]))
            ->line(__('Timings: :start - :end', ['start' => $this->schedule->start_time, 'end' => $this->schedule->end_time]))
            ->action(__('View Water Supply'), route('modules.water'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'water_schedule_id' => $this->schedule->id,
            'slot_name' => $this->schedule->slot_name,
            'source' => $this->schedule->source->value,
            'start_time' => $this->schedule->start_time,
            'end_time' => $this->schedule->end_time,
        ];
    }
}
