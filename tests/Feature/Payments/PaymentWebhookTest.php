<?php

namespace Tests\Feature\Payments;

use App\Events\PaymentConfirmed;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_webhook_test_only';

    private array $confirmedPaymentIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payment_gateway.webhook_secret' => self::SECRET,
        ]);

        Http::preventStrayRequests();

        // Count confirmations while allowing the real Orders listener to run.
        Event::listen(PaymentConfirmed::class, function (PaymentConfirmed $event) {
            $this->confirmedPaymentIds[] = $event->payment->id;
        });
    }

    public function test_successful_webhook_marks_payment_and_order_paid(): void
    {
        $payment = $this->createPendingPayment();

        $this->sendWebhook($payment)
            ->assertOk()
            ->assertExactJson(['received' => true]);

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(Order::PAID, $payment->order()->firstOrFail()->status);
        $this->assertSame([$payment->id], $this->confirmedPaymentIds);
    }

    public function test_failed_webhook_leaves_order_pending(): void
    {
        $payment = $this->createPendingPayment();

        $this->sendWebhook($payment, 'checkout.failed')->assertOk();

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
        $this->assertSame(Order::PENDING, $payment->order()->firstOrFail()->status);
        $this->assertSame([], $this->confirmedPaymentIds);
    }

    public function test_missing_signature_does_not_change_payment(): void
    {
        $payment = $this->createPendingPayment();

        $this->sendWebhook($payment, 'checkout.paid', 'missing')
            ->assertUnauthorized();

        $this->assertStillPending($payment);
    }

    public function test_invalid_signature_does_not_change_payment(): void
    {
        $payment = $this->createPendingPayment();

        $this->sendWebhook($payment, 'checkout.paid', 'invalid')
            ->assertUnauthorized();

        $this->assertStillPending($payment);
    }

    public function test_repeated_success_confirms_only_once(): void
    {
        $payment = $this->createPendingPayment();

        $this->sendWebhook($payment)->assertOk();

        $paymentBefore = $payment->fresh()->getAttributes();
        $orderBefore = $payment->order()->firstOrFail()->getAttributes();

        $this->travel(2)->minutes();

        try {
            $this->sendWebhook($payment)->assertOk();
            $this->sendWebhook($payment)->assertOk();

            // A later failure must not overwrite the completed payment.
            $this->sendWebhook($payment, 'checkout.failed')->assertOk();

            $this->assertSame(
                $paymentBefore,
                $payment->fresh()->getAttributes()
            );

            $this->assertSame(
                $orderBefore,
                $payment->order()->firstOrFail()->getAttributes()
            );

            $this->assertSame([$payment->id], $this->confirmedPaymentIds);
            $this->assertDatabaseCount('payments', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_repeated_failure_does_not_process_payment_again(): void
    {
        $payment = $this->createPendingPayment();

        $this->sendWebhook($payment, 'checkout.failed')->assertOk();

        $paymentBefore = $payment->fresh()->getAttributes();
        $orderBefore = $payment->order()->firstOrFail()->getAttributes();

        $this->travel(2)->minutes();

        try {
            $this->sendWebhook($payment, 'checkout.failed')->assertOk();

            // The first completed result wins, including a failed result.
            $this->sendWebhook($payment, 'checkout.paid')->assertOk();

            $this->assertSame(
                $paymentBefore,
                $payment->fresh()->getAttributes()
            );

            $this->assertSame(
                $orderBefore,
                $payment->order()->firstOrFail()->getAttributes()
            );

            $this->assertSame([], $this->confirmedPaymentIds);
            $this->assertDatabaseCount('payments', 1);
        } finally {
            $this->travelBack();
        }
    }

    private function assertStillPending(Payment $payment): void
    {
        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
        $this->assertSame(Order::PENDING, $payment->order()->firstOrFail()->status);
        $this->assertSame([], $this->confirmedPaymentIds);
    }

    private function createPendingPayment(): Payment
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 370,
            'payment_method' => 'online',
        ]);

        return Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => $order->total,
            'gateway_reference' => 'cs_webhook_test_'.$order->id,
        ]);
    }

    private function sendWebhook(
        Payment $payment,
        string $type = 'checkout.paid',
        string $signatureMode = 'valid'
    ): TestResponse {
        $body = json_encode([
            'type' => $type,
            'data' => ['id' => $payment->gateway_reference],
        ], JSON_THROW_ON_ERROR);

        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ];

        if ($signatureMode !== 'missing') {
            $headers['HTTP_X_MOCK_SIGNATURE'] = $signatureMode === 'invalid'
                ? 'invalid-signature'
                : hash_hmac('sha256', $body, self::SECRET);
        }

        return $this->call(
            'POST',
            route('payments.webhook'),
            [],
            [],
            [],
            $headers,
            $body
        );
    }
}