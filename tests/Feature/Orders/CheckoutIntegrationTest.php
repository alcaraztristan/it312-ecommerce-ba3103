<?php

namespace Tests\Feature\Orders;

use App\Contracts\OrderServiceInterface;
use App\Contracts\PaymentServiceInterface;
use App\Contracts\UserServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Users\Models\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class CheckoutIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_create_from_cart_uses_default_address_when_address_id_is_omitted(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $userWithoutAddress = User::factory()->create(['role' => 'customer']);
        $product = Product::firstOrFail();

        $defaultAddress = $this->createAddress($customer, [
            'recipient' => 'Juan Default',
            'street' => '45 Mabini St',
            'city' => 'Nasugbu',
            'is_default' => true,
        ]);

        $this->createAddress($customer, [
            'recipient' => 'Juan Secondary',
            'street' => '99 Newer Ave',
            'city' => 'Lipa',
            'is_default' => false,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1]);

        $order = app(OrderServiceInterface::class)->createFromCart($customer->id, [
            'payment_method' => 'cod',
        ]);

        $this->assertSame($defaultAddress->id, $order->address_id);
        $this->assertSame($defaultAddress->fullAddress(), $order->shipping_address);

        // When user has no saved addresses, getDefaultAddress() returns null
        $this->actingAs($userWithoutAddress)
            ->post(route('cart.add', $product), ['quantity' => 1]);

        $orderWithoutAddress = app(OrderServiceInterface::class)->createFromCart($userWithoutAddress->id, [
            'payment_method' => 'cod',
        ]);

        $this->assertNull($orderWithoutAddress->address_id);
        $this->assertNull($orderWithoutAddress->shipping_address);
    }

    public function test_create_from_cart_calls_user_service_get_default_address_when_address_id_is_omitted(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $defaultAddress = $this->createAddress($customer, [
            'recipient' => 'Contract Default',
            'street' => '12 Rizal Blvd',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1]);

        $this->mock(UserServiceInterface::class, function (MockInterface $mock) use ($customer, $defaultAddress): void {
            $mock->shouldReceive('getDefaultAddress')
                ->once()
                ->with($customer->id)
                ->andReturn($defaultAddress);
        });

        app()->forgetInstance(OrderServiceInterface::class);

        $order = app(OrderServiceInterface::class)->createFromCart($customer->id, [
            'payment_method' => 'cod',
        ]);

        $this->assertSame($defaultAddress->id, $order->address_id);
        $this->assertSame($defaultAddress->fullAddress(), $order->shipping_address);
    }

    public function test_checkout_store_redirects_away_when_online_payment_returns_checkout_url(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $checkoutUrl = 'https://gateway.example.test/checkout/cs_test_123';

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1]);

        $this->mock(PaymentServiceInterface::class, function (MockInterface $mock) use ($customer, $checkoutUrl): void {
            $mock->shouldReceive('createPayment')
                ->once()
                ->withArgs(fn (Order $order, string $method): bool => $order->user_id === $customer->id && $method === 'online')
                ->andReturnUsing(function (Order $order, string $method) use ($checkoutUrl): Payment {
                    return Payment::create([
                        'order_id' => $order->id,
                        'method' => $method,
                        'status' => Payment::PENDING,
                        'amount' => $order->total,
                        'gateway_reference' => 'cs_test_123',
                        'checkout_url' => $checkoutUrl,
                    ]);
                });
        });

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'online'])
            ->assertRedirect($checkoutUrl);

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->assertSame(Order::PENDING, $order->status);
        $this->assertSame('online', $order->payment_method);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'checkout_url' => $checkoutUrl,
        ]);
    }

    public function test_checkout_store_keeps_order_pending_with_success_message_when_checkout_url_is_null(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1]);

        $this->mock(PaymentServiceInterface::class, function (MockInterface $mock) use ($customer): void {
            $mock->shouldReceive('createPayment')
                ->once()
                ->withArgs(fn (Order $order, string $method): bool => $order->user_id === $customer->id && $method === 'online')
                ->andReturnUsing(function (Order $order, string $method): Payment {
                    return Payment::create([
                        'order_id' => $order->id,
                        'method' => $method,
                        'status' => Payment::PENDING,
                        'amount' => $order->total,
                        'checkout_url' => null,
                    ]);
                });
        });

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'online']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $response
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas(
                'success',
                "Order {$order->number()} placed. Online payment gateway is currently unavailable, so your order remains pending."
            );

        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertSame('online', $order->payment_method);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'checkout_url' => null,
        ]);
    }

    public function test_checkout_view_displays_address_book_links(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee(route('addresses.index'), false)
            ->assertSee('Manage addresses')
            ->assertSee(route('addresses.create'), false)
            ->assertSee('Add shipping address');

        $this->createAddress($customer, ['is_default' => true]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee(route('addresses.index'), false)
            ->assertSee('Manage addresses');
    }

    public function test_order_detail_view_displays_continue_online_payment_link_when_pending_with_checkout_url(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $checkoutUrl = 'https://gateway.example.test/checkout/cs_resume_123';

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'online',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => $product->price,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => 370.00,
            'gateway_reference' => 'cs_resume_123',
            'checkout_url' => $checkoutUrl,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Continue online payment')
            ->assertSee($checkoutUrl, false);

        // Hidden when checkout_url is missing
        $payment->update(['checkout_url' => null]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Continue online payment');

        // Hidden when payment is already paid
        $payment->update([
            'checkout_url' => $checkoutUrl,
            'status' => Payment::PAID,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Continue online payment');

        // Hidden when order is no longer pending
        $payment->update(['status' => Payment::PENDING]);
        $order->update(['status' => Order::CANCELLED]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Continue online payment');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createAddress(User $user, array $overrides = []): Address
    {
        return Address::create(array_merge([
            'user_id' => $user->id,
            'recipient' => 'Juan Dela Cruz',
            'phone' => '09171234567',
            'street' => '45 Mabini St',
            'barangay' => 'Brgy. 1',
            'city' => 'Nasugbu',
            'province' => 'Batangas',
            'region' => 'Region IV-A',
            'postal_code' => '4231',
            'is_default' => false,
        ], $overrides));
    }
}
