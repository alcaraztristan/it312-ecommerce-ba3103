<?php

namespace Tests\Feature\Orders;

use App\Contracts\OrderServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Users\Models\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class OrderEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guests_are_redirected_to_login_for_orders_and_checkout_routes(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220.00,
            'discount' => 0,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'cod',
        ]);

        $this->get(route('checkout.show'))->assertRedirect(route('login'));
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('orders.show', $order))->assertRedirect(route('login'));
        $this->post(route('orders.cancel', $order))->assertRedirect(route('login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
    }

    public function test_order_service_find_loads_items_and_returns_null_for_non_existent_id(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $service = app(OrderServiceInterface::class);

        $found = $service->find($order->id);

        $this->assertNotNull($found);
        $this->assertSame($order->id, $found->id);
        $this->assertTrue($found->relationLoaded('items'));
        $this->assertCount(1, $found->items);
        $this->assertSame($product->id, $found->items->first()->product_id);

        $this->assertNull($service->find(999999));
    }

    public function test_create_from_cart_throws_for_unsupported_payment_method(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);

        $this->expectException(InvalidArgumentException::class);
        app(OrderServiceInterface::class)->createFromCart($customer->id, [
            'payment_method' => 'crypto',
        ]);
    }

    public function test_create_from_cart_throws_for_another_users_address_id(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $otherUser = User::factory()->create(['role' => 'customer']);
        $product = Product::firstOrFail();

        $otherAddress = Address::create([
            'user_id' => $otherUser->id,
            'recipient' => 'Other User',
            'phone' => '09171234567',
            'street' => '456 Mabini St',
            'city' => 'Batangas City',
            'province' => 'Batangas',
            'region' => 'CALABARZON',
            'postal_code' => '4200',
            'is_default' => true,
        ]);

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);

        $this->expectException(InvalidArgumentException::class);
        app(OrderServiceInterface::class)->createFromCart($customer->id, [
            'payment_method' => 'cod',
            'address_id' => $otherAddress->id,
        ]);
    }

    public function test_order_and_order_item_helper_methods_return_expected_values(): void
    {
        $order = new Order(['status' => Order::PENDING]);
        $order->id = 12;

        $this->assertSame('ORD-000012', $order->number());
        $this->assertTrue($order->isCancellable());
        $this->assertSame([Order::PAID, Order::CANCELLED], $order->nextStatuses());

        $order->status = Order::PAID;
        $this->assertSame([Order::SHIPPED, Order::CANCELLED], $order->nextStatuses());

        $order->status = Order::SHIPPED;
        $this->assertFalse($order->isCancellable());
        $this->assertSame([Order::COMPLETED], $order->nextStatuses());

        $order->status = Order::COMPLETED;
        $this->assertFalse($order->isCancellable());
        $this->assertSame([], $order->nextStatuses());

        $order->status = Order::CANCELLED;
        $this->assertFalse($order->isCancellable());
        $this->assertSame([], $order->nextStatuses());

        $item = new OrderItem([
            'quantity' => 3,
            'unit_price' => 220.00,
        ]);

        $this->assertEquals(660.00, $item->lineTotal());
    }
}
