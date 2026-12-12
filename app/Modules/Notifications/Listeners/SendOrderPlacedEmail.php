<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderPlaced;
use App\Modules\Notifications\Support\OrderEmailData;

class SendOrderPlacedEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order;
        $order->loadMissing(['user', 'items']);

        if (! $order->user) {
            return;
        }

        $this->notifications->send(
            $order->user,
            'order_placed',
            OrderEmailData::fromOrder($order),
        );
    }
}
