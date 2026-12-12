<?php

namespace App\Modules\Notifications\Support;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;

/**
 * Builds normalized notification payload arrays from Order models.
 */
class OrderEmailData
{
    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public static function fromOrder(Order $order, array $extra = []): array
    {
        $order->loadMissing('items');

        $items = $order->items->map(static fn (OrderItem $item): array => [
            'product_id' => $item->product_id,
            'name' => $item->product_name,
            'quantity' => $item->quantity,
            'unit_price' => number_format((float) $item->unit_price, 2),
            'line_total' => number_format($item->lineTotal(), 2),
        ])->values()->all();

        return array_merge([
            'order_id' => $order->id,
            'order_number' => $order->number(),
            'status' => $order->status,
            'subtotal' => number_format((float) $order->subtotal, 2),
            'discount' => number_format((float) $order->discount, 2),
            'shipping_fee' => number_format((float) $order->shipping_fee, 2),
            'total' => number_format((float) $order->total, 2),
            'payment_method' => $order->paymentMethodLabel(),
            'shipping_address' => $order->shipping_address,
            'items' => $items,
        ], $extra);
    }
}
