<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderShipped;
use App\Modules\Notifications\Support\OrderEmailData;

class SendOrderShippedEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(OrderShipped $event): void
    {
        $shipment = $event->shipment;
        $shipment->loadMissing(['order.user', 'order.items']);

        $order = $shipment->order;
        if (! $order || ! $order->user) {
            return;
        }

        $this->notifications->send(
            $order->user,
            'order_shipped',
            OrderEmailData::fromOrder($order, [
                'shipment_id' => $shipment->id,
                'courier' => $shipment->courier,
                'tracking_number' => $shipment->tracking_number,
                'shipped_at' => $shipment->shipped_at?->toDateTimeString(),
            ]),
        );
    }
}
