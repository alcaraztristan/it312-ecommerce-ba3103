<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\PaymentConfirmed;
use App\Modules\Notifications\Support\OrderEmailData;

class SendPaymentConfirmedEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(PaymentConfirmed $event): void
    {
        $payment = $event->payment;
        $payment->loadMissing(['order.user', 'order.items']);

        $order = $payment->order;
        if (! $order || ! $order->user) {
            return;
        }

        $this->notifications->send(
            $order->user,
            'payment_confirmed',
            OrderEmailData::fromOrder($order, [
                'payment_id' => $payment->id,
                'amount_paid' => number_format((float) $payment->amount, 2),
                'gateway_reference' => $payment->gateway_reference,
                'paid_at' => $payment->paid_at?->toDateTimeString(),
            ]),
        );
    }
}
