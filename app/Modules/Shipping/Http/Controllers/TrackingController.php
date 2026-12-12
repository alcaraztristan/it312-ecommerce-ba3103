<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Contracts\ShippingServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function show(Order $order, ShippingServiceInterface $shipping): View
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        $order->loadMissing('items.product');
        $shipment = $shipping->getTracking($order->id);

        return view('shipping::tracking', compact('order', 'shipment'));
    }
}
