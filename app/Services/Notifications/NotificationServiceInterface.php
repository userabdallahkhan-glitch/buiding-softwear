<?php

namespace App\Services\Notifications;

use App\Models\User;

interface NotificationServiceInterface
{
    /**
     * Send a notification to a user across configured channels (in-app, email, future SMS/WhatsApp).
     *
     * @param  array<string, mixed>  $data
     */
    public function send(User $user, string $title, string $body, array $data = [], array $channels = ['database', 'mail']): void;
}
