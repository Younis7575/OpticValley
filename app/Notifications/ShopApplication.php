<?php

namespace App\Notifications;

use App\Models\Shop;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Emails about an OpticShop sign-up: received / approved / rejected (to the shop) and new request (to the admin). */
class ShopApplication extends Notification
{
    public function __construct(public Shop $shop, public string $event) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->shop;
        $hello = 'Assalam o Alaikum '.($s->owner_name ?: $s->name).',';

        return match ($this->event) {
            'received' => (new MailMessage)
                ->subject("We received your OpticShop request: {$s->name}")
                ->greeting($hello)
                ->line("Thank you for registering **{$s->name}** as an OpticShop on OpticValley.")
                ->line('Your request has been submitted and our team will review it shortly. You will get another email as soon as it is approved or declined.')
                ->line('You cannot sign in until the request is approved.'),
            'approved' => (new MailMessage)
                ->subject("Your OpticShop {$s->name} is approved")
                ->greeting($hello)
                ->line("Good news! **{$s->name}** has been approved as an OpticShop on OpticValley.")
                ->line('You can now sign in with the email and password you chose when registering, add your products and see orders for them.')
                ->action('Sign in to your shop', route('shops.login'))
                ->line('New products appear on the website after OpticValley reviews them.'),
            'rejected' => tap((new MailMessage)
                ->subject("Update on your OpticShop request: {$s->name}")
                ->greeting($hello)
                ->line("Thank you for your interest in selling on OpticValley. After review, we are unable to approve **{$s->name}** at this time."), function ($m) use ($s) {
                    if ($s->rejection_reason) {
                        $m->line('Reason: '.$s->rejection_reason);
                    }
                    $m->line('If you have questions, simply reply to this email or contact us through the website.');
                }),
            'admin' => (new MailMessage)
                ->subject("New OpticShop request: {$s->name}")
                ->greeting('New shop registration')
                ->line("**{$s->name}** has asked to join OpticValley as an OpticShop.")
                ->line(collect(['Owner: '.$s->owner_name, 'Phone: '.$s->phone, 'Email: '.$s->email, 'City: '.$s->city])->join(' · '))
                ->action('Review the request', route('admin.shops.index', ['status' => 'pending'])),
        };
    }
}
