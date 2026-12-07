<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordOtp extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Your OpticValley password reset code: {$this->code}")
            ->greeting('Password reset')
            ->line('Use this code to reset your password:')
            ->line("**{$this->code}**")
            ->line('The code expires in 10 minutes. If you did not ask to reset your password, you can ignore this email; your password stays the same.');
    }
}
