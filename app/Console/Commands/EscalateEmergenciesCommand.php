<?php

namespace App\Console\Commands;

use App\Models\Incident;
use App\Models\User;
use App\Notifications\EmergencyAlertNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class EscalateEmergenciesCommand extends Command
{
    protected $signature = 'emergencies:escalate';

    protected $description = 'Escalate unacknowledged emergency incidents older than 15 minutes';

    public function handle(): int
    {
        $cutoff = now()->subMinutes(15);

        $incidents = Incident::query()
            ->whereNull('acknowledged_at')
            ->whereNull('resolved_at')
            ->whereNull('escalated_at')
            ->where('occurred_at', '<=', $cutoff)
            ->get();

        if ($incidents->isEmpty()) {
            $this->info('No unacknowledged incidents to escalate.');

            return self::SUCCESS;
        }

        $admins = User::query()->where('is_active', true)->role('Society Admin')->get();

        foreach ($incidents as $incident) {
            $incident->update(['escalated_at' => now()]);
            Notification::send($admins, new EmergencyAlertNotification($incident, isEscalation: true));
        }

        $this->info("Escalated {$incidents->count()} emergency incident(s).");

        return self::SUCCESS;
    }
}
