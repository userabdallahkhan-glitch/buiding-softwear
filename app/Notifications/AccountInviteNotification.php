<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Password;

class AccountInviteNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $societyName
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $token = Password::broker()->createToken($notifiable);
        $url = url(route('password.reset', [
            'token' => $token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject(__('You are invited to :society', ['society' => $this->societyName]))
            ->line(__('An account has been created for you on :society.', ['society' => $this->societyName]))
            ->action(__('Set Your Password'), $url)
            ->line(__('If you did not expect this invitation, please contact your Society Admin.'));
    }
}
