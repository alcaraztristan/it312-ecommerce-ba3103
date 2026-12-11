<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;

class PaymentReturnController extends Controller
{
    public function __invoke(Request $request, OrderServiceInterface $orders)
    {
        // Get the checkout ID sent back by the gateway.
        $reference = $request->query('checkout_id');

        if (! is_string($reference) || $reference === '' || strlen($reference) > 255) {
            abort(404);
        }

        // Find the online payment for this checkout.
        $payment = Payment::where('gateway_reference', $reference)
            ->where('method', 'online')
            ->firstOrFail();

        // Get the order through the Orders module's interface.
        $order = $orders->find($payment->order_id);

        // Customers can only view their own payments.
        if (! $order || $order->user_id !== $request->user()->id) {
            abort(404);
        }

        // Show the saved payment status without changing it.
        return view('payments::result', compact('payment', 'order'));
    }
}