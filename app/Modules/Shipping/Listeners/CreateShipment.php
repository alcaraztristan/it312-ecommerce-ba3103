<?php

namespace App\Modules\Shipping\Listeners;

use App\Events\OrderPlaced;
use App\Modules\Shipping\Models\Shipment;

class CreateShipment
{
    public function handle(OrderPlaced $event): void
    {
        Shipment::firstOrCreate(
            ['order_id' => $event->order->id],
            ['status' => 'preparing'],
        );
    }
}
