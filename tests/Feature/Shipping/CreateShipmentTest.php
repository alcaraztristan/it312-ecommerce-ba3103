<?php

namespace Tests\Feature\Shipping;

use App\Contracts\ShippingServiceInterface;
use App\Events\OrderPlaced;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_order_placed_event_creates_preparing_shipment(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'cod',
        ]);

        OrderPlaced::dispatch($order);

        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);

        $tracking = app(ShippingServiceInterface::class)->getTracking($order->id);
        $this->assertNotNull($tracking);
        $this->assertSame('preparing', $tracking->status);
    }

    public function test_create_shipment_is_idempotent_when_order_placed_fires_twice(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'cod',
        ]);

        OrderPlaced::dispatch($order);
        OrderPlaced::dispatch($order);

        $this->assertSame(1, Shipment::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);
    }

    public function test_checkout_creates_one_preparing_shipment_for_order(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();

        $this->assertSame(1, Shipment::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);
    }
}
