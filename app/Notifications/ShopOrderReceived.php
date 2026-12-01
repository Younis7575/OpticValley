<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Shop;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShopOrderReceived extends Notification
{
    public function __construct(public Order $order, public Shop $shop) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $items = $this->order->items->where('shop_id', $this->shop->id);
        $mail = (new MailMessage)
            ->subject("New OpticValley order {$this->order->order_number} for {$this->shop->name}")
            ->greeting("Assalam o Alaikum {$this->shop->name},")
            ->line('A customer has ordered your products on OpticValley:');
        foreach ($items as $i) {
            $mail->line("• {$i->quantity} × {$i->name}".($i->variant_name ? " ({$i->variant_name})" : '').($i->lens_name ? " + {$i->lens_name}" : ''));
        }

        return $mail->action('View the order', route('admin.partner.orders.show', $this->order))
            ->line('Please prepare the items and update their status in your OpticShop panel.');
    }
}
