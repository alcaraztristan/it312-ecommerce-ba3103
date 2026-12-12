<?php

namespace App\Modules\Payments\Services;

use App\Contracts\PaymentServiceInterface;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\Log;
use App\Events\PaymentConfirmed;
use Illuminate\Support\Facades\DB;
use Throwable;

class PaymentService implements PaymentServiceInterface
{
    public function __construct(private GatewayClient $gateway) {}

    public function createPayment(Order $order, string $method): Payment
    {
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => $method,
            'status' => Payment::PENDING,
            'amount' => $order->total,
        ]);

        if ($method === 'online') {
            try {
                $checkout = $this->gateway->createCheckout($payment);

                $payment->update([
                    'gateway_reference' => $checkout['id'],
                    'checkout_url' => $checkout['checkout_url'],
                ]);
            } catch (Throwable $e) {
                // Gateway down: the order stays pending and the customer stays on our site.
                Log::warning('Could not create checkout', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            }
        }

        return $payment;
    }

    public function handleWebhook(array $payload): void
{
    $status = match ($payload['type'] ?? null) {
        'checkout.paid' => Payment::PAID,
        'checkout.failed' => Payment::FAILED,
        default => null,
    };

    $reference = data_get($payload, 'data.id');

    if ($status === null || ! is_string($reference) || $reference === '') {
        return;
    }

    DB::transaction(function () use ($reference, $status) {
        $payment = Payment::where('gateway_reference', $reference)
            ->where('method', 'online')
            ->first();

        if (! $payment) {
            return;
        }

        // Only the first webhook can change a pending payment.
        $updated = Payment::whereKey($payment->id)
            ->where('method', 'online')
            ->where('status', Payment::PENDING)
            ->update([
                'status' => $status,
                'paid_at' => $status === Payment::PAID ? now() : null,
            ]);

        if ($updated === 1 && $status === Payment::PAID) {
            PaymentConfirmed::dispatch($payment->refresh());
        }
    }, 3);
}
}
