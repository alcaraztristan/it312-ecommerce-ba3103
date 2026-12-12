<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OnlineCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payment_gateway.url' => 'https://gateway.example.test',
            'services.payment_gateway.secret' => 'sk_test_checkout',
        ]);

        Http::preventStrayRequests();
    }

    public function test_online_checkout_saves_payment_and_redirects_to_gateway(): void
    {
        $checkoutUrl = 'https://gateway.example.test/checkout/cs_checkout_test';

        Http::fake([
            'https://gateway.example.test/v1/checkouts' => Http::response([
                'id' => 'cs_checkout_test',
                'checkout_url' => $checkoutUrl,
                'status' => 'open',
            ], 200),
        ]);

        $customer = $this->customerWithCart();

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'payment_method' => 'online',
            ])
            ->assertRedirect($checkoutUrl);

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $payment = Payment::where('order_id', $order->id)->firstOrFail();

        $this->assertSame(Order::PENDING, $order->status);
        $this->assertSame('online', $order->payment_method);
        $this->assertSame('online', $payment->method);
        $this->assertSame(Payment::PENDING, $payment->status);
        $this->assertEquals($order->total, $payment->amount);
        $this->assertSame('cs_checkout_test', $payment->gateway_reference);
        $this->assertSame($checkoutUrl, $payment->checkout_url);
        $this->assertNull($payment->paid_at);
        $this->assertDatabaseCount('payments', 1);

        Http::assertSent(function (Request $request) use ($order, $payment) {
            return $request->method() === 'POST'
                && $request->url() === 'https://gateway.example.test/v1/checkouts'
                && $request->hasHeader('Authorization', 'Bearer sk_test_checkout')
                && (float) $request['amount'] === (float) $order->total
                && $request['reference'] === 'PAY-'.$payment->id
                && $request['success_url'] === route('payments.success')
                && $request['cancel_url'] === route('payments.failed')
                && $request['webhook_url'] === route('payments.webhook');
        });

        Http::assertSentCount(1);
    }

    public function test_gateway_error_keeps_order_and_payment_pending(): void
    {
        Http::fake([
            'https://gateway.example.test/v1/checkouts' => Http::response([
                'message' => 'Gateway unavailable',
            ], 500),
        ]);

        $customer = $this->customerWithCart();

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'payment_method' => 'online',
            ])
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success', function ($message) {
                return str_contains($message, 'gateway is currently unavailable');
            });

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $payment = Payment::where('order_id', $order->id)->firstOrFail();

        $this->assertSame(Order::PENDING, $order->status);
        $this->assertSame('online', $payment->method);
        $this->assertSame(Payment::PENDING, $payment->status);
        $this->assertEquals($order->total, $payment->amount);
        $this->assertNull($payment->gateway_reference);
        $this->assertNull($payment->checkout_url);
        $this->assertNull($payment->paid_at);
        $this->assertDatabaseCount('payments', 1);

        Http::assertSentCount(1);
    }

    private function customerWithCart(): User
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('cart.index'));

        return $customer;
    }
}