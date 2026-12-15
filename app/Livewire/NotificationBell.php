<?php

namespace App\Livewire;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationBell extends Component
{
    public function markAsRead(string $notificationId): void
    {
        $notification = Auth::user()
            ?->notifications()
            ->where('id', $notificationId)
            ->first();

        if ($notification && $notification->read_at === null) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        Auth::user()?->unreadNotifications->markAsRead();
    }

    /**
     * Format a database notification into a title, subtitle, and target URL.
     *
     * @return array{title: string, body: string, url: string, is_urgent: bool}
     */
    public function formatNotification(DatabaseNotification $notification): array
    {
        $data = $notification->data ?? [];
        $shortType = class_basename($notification->type);

        return match ($shortType) {
            'EmergencyAlertNotification' => [
                'title' => ! empty($data['is_escalation']) ? __('Escalated Emergency') : __('Emergency Alert'),
                'body' => ucfirst(str_replace('_', ' ', (string) ($data['type'] ?? 'emergency'))).' · '.($data['location'] ?? ''),
                'url' => route('modules.emergencies'),
                'is_urgent' => true,
            ],
            'MaintenanceDueReminderNotification' => [
                'title' => __('Maintenance Due Reminder'),
                'body' => ($data['flat_no'] ?? '').' · ₹'.number_format((float) ($data['balance_due'] ?? 0), 2).' ('.($data['billing_month'] ?? '').')',
                'url' => route('modules.my-dues'),
                'is_urgent' => false,
            ],
            'WaterScheduleChangedNotification' => [
                'title' => __('Water Schedule Updated'),
                'body' => ($data['slot_name'] ?? '').' ('.($data['start_time'] ?? '').' - '.($data['end_time'] ?? '').')',
                'url' => route('modules.water'),
                'is_urgent' => false,
            ],
            'NoticePublishedNotification' => [
                'title' => __('New Society Notice'),
                'body' => (string) ($data['title'] ?? __('Notice')),
                'url' => route('modules.notices'),
                'is_urgent' => false,
            ],
            'WorkRequestStatusNotification' => [
                'title' => __('Work Request Updated'),
                'body' => ($data['request_no'] ?? '').' · '.ucfirst(str_replace('_', ' ', (string) ($data['status'] ?? ''))),
                'url' => route('modules.my-requests'),
                'is_urgent' => false,
            ],
            default => [
                'title' => __('Notification'),
                'body' => (string) ($data['title'] ?? $data['message'] ?? $shortType),
                'url' => route('dashboard'),
                'is_urgent' => false,
            ],
        };
    }

    public function render()
    {
        $user = Auth::user();
        $notifications = $user
            ? $user->notifications()->latest()->limit(10)->get()
            : collect();

        $unreadCount = $user
            ? $user->unreadNotifications()->count()
            : 0;

        return view('livewire.notification-bell', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }
}
