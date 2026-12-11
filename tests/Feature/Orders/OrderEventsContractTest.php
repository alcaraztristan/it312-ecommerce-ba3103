<?php

namespace Tests\Feature\Orders;

use App\Contracts\OrderServiceInterface;
use App\Events\OrderPlaced;
use App\Events\OrderShipped;
use App\Events\PaymentConfirmed;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OrderEventsContractTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_order_placed_is_dispatched_with_created_order_and_normalized_voucher_code(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $secondCustomer = User::factory()->create(['role' => 'customer']);
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 2]);

        Event::fake([OrderPlaced::class]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'payment_method' => 'cod',
                'voucher_code' => '  welcome10  ',
            ])
            ->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->assertSame('WELCOME10', $order->voucher_code);
        Event::assertDispatched(OrderPlaced::class, function (OrderPlaced $event) use ($order): bool {
            return $event->order->is($order) && $event->voucherCode === 'WELCOME10';
        });

        // Verify direct service contract callers also receive normalized voucherCode
        $this->actingAs($secondCustomer)
            ->post(route('cart.add', $product), ['quantity' => 2]);

        $serviceOrder = app(OrderServiceInterface::class)->createFromCart($secondCustomer->id, [
            'payment_method' => 'cod',
            'voucher_code' => '  welcome10  ',
        ]);

        $this->assertSame('WELCOME10', $serviceOrder->voucher_code);
        Event::assertDispatched(OrderPlaced::class, function (OrderPlaced $event) use ($serviceOrder): bool {
            return $event->order->is($serviceOrder) && $event->voucherCode === 'WELCOME10';
        });
    }

    public function test_mark_order_paid_ignores_payment_confirmed_when_order_is_cancelled_or_missing(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $cancelledOrder = Order::create([
            'user_id' => $customer->id,
            'status' => Order::CANCELLED,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'online',
        ]);

        $cancelledOrderPayment = Payment::create([
            'order_id' => $cancelledOrder->id,
            'method' => 'online',
            'status' => Payment::PAID,
            'amount' => 370.00,
        ]);

        PaymentConfirmed::dispatch($cancelledOrderPayment);

        $this->assertSame(Order::CANCELLED, $cancelledOrder->fresh()->status);

        $missingOrderPayment = new Payment([
            'order_id' => 999999,
            'method' => 'online',
            'status' => Payment::PAID,
            'amount' => 370.00,
        ]);

        PaymentConfirmed::dispatch($missingOrderPayment);

        $this->assertNull(Order::find(999999));
    }

    public function test_mark_order_shipped_ignores_order_shipped_when_order_is_pending_or_cancelled(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $pendingOrder = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'cod',
        ]);

        $pendingShipment = Shipment::create([
            'order_id' => $pendingOrder->id,
            'courier' => 'J&T Express',
            'tracking_number' => 'JT-100001',
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        OrderShipped::dispatch($pendingShipment);

        $this->assertSame(Order::PENDING, $pendingOrder->fresh()->status);

        $cancelledOrder = Order::create([
            'user_id' => $customer->id,
            'status' => Order::CANCELLED,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'cod',
        ]);

        $cancelledShipment = Shipment::create([
            'order_id' => $cancelledOrder->id,
            'courier' => 'J&T Express',
            'tracking_number' => 'JT-100002',
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        OrderShipped::dispatch($cancelledShipment);

        $this->assertSame(Order::CANCELLED, $cancelledOrder->fresh()->status);
    }
}
