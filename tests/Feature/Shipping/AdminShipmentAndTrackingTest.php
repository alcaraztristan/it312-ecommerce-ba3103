<?php

namespace Tests\Feature\Shipping;

use App\Events\OrderShipped;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminShipmentAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function createOrderWithShipment(User $customer, string $orderStatus = Order::PAID, string $shipmentStatus = 'preparing'): array
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $orderStatus,
            'subtotal' => 500.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 650.00,
            'payment_method' => 'online',
            'shipping_address' => '123 Rizal St, Batangas City, Batangas',
        ]);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => $shipmentStatus,
            'courier' => $shipmentStatus === 'shipped' ? 'J&T Express' : null,
            'tracking_number' => $shipmentStatus === 'shipped' ? 'JT-EXIST-001' : null,
            'shipped_at' => $shipmentStatus === 'shipped' ? now() : null,
        ]);

        return [$order, $shipment];
    }

    public function test_guest_is_redirected_and_non_admin_receives_403_on_admin_shipments(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [, $shipment] = $this->createOrderWithShipment($customer);

        $this->get(route('admin.shipments.index'))->assertRedirect(route('login'));
        $this->post(route('admin.shipments.ship', $shipment), [
            'courier' => 'J&T Express',
            'tracking_number' => 'JT-1001',
        ])->assertRedirect(route('login'));

        $this->actingAs($customer)->get(route('admin.shipments.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.shipments.ship', $shipment), [
            'courier' => 'J&T Express',
            'tracking_number' => 'JT-1001',
        ])->assertForbidden();
    }

    public function test_admin_can_view_shipments_list(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [$order] = $this->createOrderWithShipment($customer);

        $this->actingAs($admin)
            ->get(route('admin.shipments.index'))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee($customer->name);
    }

    public function test_admin_ship_validates_courier_and_tracking_number(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [, $shipment] = $this->createOrderWithShipment($customer);

        $this->actingAs($admin)
            ->from(route('admin.shipments.index'))
            ->post(route('admin.shipments.ship', $shipment), [])
            ->assertRedirect(route('admin.shipments.index'))
            ->assertSessionHasErrors(['courier', 'tracking_number']);

        $this->assertSame('preparing', $shipment->fresh()->status);
    }

    public function test_admin_marking_shipment_as_shipped_updates_database_and_dispatches_order_shipped(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [, $shipment] = $this->createOrderWithShipment($customer, Order::PAID);

        Event::fake([OrderShipped::class]);

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'J&T Express',
                'tracking_number' => 'JT-2026-0001',
            ])
            ->assertRedirect(route('admin.shipments.index'))
            ->assertSessionHas('success');

        $shipment->refresh();

        $this->assertSame('J&T Express', $shipment->courier);
        $this->assertSame('JT-2026-0001', $shipment->tracking_number);
        $this->assertSame('shipped', $shipment->status);
        $this->assertNotNull($shipment->shipped_at);

        Event::assertDispatched(OrderShipped::class, function (OrderShipped $event) use ($shipment): bool {
            return $event->shipment->is($shipment);
        });
    }

    public function test_admin_marking_shipment_as_shipped_transitions_paid_order_to_shipped(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [$order, $shipment] = $this->createOrderWithShipment($customer, Order::PAID);

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'LBC Express',
                'tracking_number' => 'LBC-998877',
            ])
            ->assertRedirect(route('admin.shipments.index'));

        $this->assertSame('shipped', $shipment->fresh()->status);
        $this->assertSame(Order::SHIPPED, $order->fresh()->status);
    }

    public function test_already_shipped_shipment_cannot_be_dispatched_again(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [, $shipment] = $this->createOrderWithShipment($customer, Order::SHIPPED, 'shipped');

        Event::fake([OrderShipped::class]);

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'Flash Express',
                'tracking_number' => 'FL-9999',
            ])
            ->assertRedirect(route('admin.shipments.index'))
            ->assertSessionHas('error');

        $shipment->refresh();
        $this->assertSame('J&T Express', $shipment->courier);
        $this->assertSame('JT-EXIST-001', $shipment->tracking_number);

        Event::assertNotDispatched(OrderShipped::class);
    }

    public function test_cancelled_order_shipment_cannot_be_dispatched(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [, $shipment] = $this->createOrderWithShipment($customer, Order::CANCELLED, 'preparing');

        Event::fake([OrderShipped::class]);

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'LBC Express',
                'tracking_number' => 'LBC-0000',
            ])
            ->assertRedirect(route('admin.shipments.index'))
            ->assertSessionHas('error');

        $this->assertSame('preparing', $shipment->fresh()->status);
        Event::assertNotDispatched(OrderShipped::class);
    }

    public function test_customer_tracking_page_enforces_auth_and_owner_only_access(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        [$order, $shipment] = $this->createOrderWithShipment($owner, Order::SHIPPED, 'shipped');

        $this->get(route('shipping.tracking', $order))
            ->assertRedirect(route('login'));

        $this->actingAs($otherCustomer)
            ->get(route('shipping.tracking', $order))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('shipping.tracking', $order))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee($shipment->courier)
            ->assertSee($shipment->tracking_number)
            ->assertSee('shipped');
    }

    public function test_customer_tracking_page_handles_missing_shipment_gracefully(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();

        $order = Order::create([
            'user_id' => $owner->id,
            'status' => Order::PENDING,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'cod',
        ]);

        $this->actingAs($owner)
            ->get(route('shipping.tracking', $order))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee('No tracking information yet');
    }
}
