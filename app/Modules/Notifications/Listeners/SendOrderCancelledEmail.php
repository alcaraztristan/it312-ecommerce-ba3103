<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderCancelled;
use App\Modules\Notifications\Support\OrderEmailData;

class SendOrderCancelledEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(OrderCancelled $event): void
    {
        $order = $event->order;
        $order->loadMissing(['user', 'items']);

        if (! $order->user) {
            return;
        }

        $this->notifications->send(
            $order->user,
            'order_cancelled',
            OrderEmailData::fromOrder($order),
        );
    }
}
