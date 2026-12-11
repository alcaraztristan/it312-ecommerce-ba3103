<?php

namespace Tests\Feature\Orders;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_can_search_orders_by_customer_name_and_customer_email(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $juan = User::where('email', 'customer@shop.test')->firstOrFail();

        $maria = User::factory()->create([
            'name' => 'Maria Clara Santos',
            'email' => 'maria.clara@example.test',
            'role' => 'customer',
        ]);

        $andres = User::factory()->create([
            'name' => 'Andres Bonifacio',
            'email' => 'andres.katipunan@example.test',
            'role' => 'customer',
        ]);

        $juanOrder = $this->createOrderForUser($juan);
        $mariaOrder = $this->createOrderForUser($maria);
        $andresOrder = $this->createOrderForUser($andres);

        // Search by customer name (including leading/trailing whitespace trimming)
        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => '  Maria Clara  ']))
            ->assertOk()
            ->assertSee($mariaOrder->number())
            ->assertSee($maria->name)
            ->assertDontSee($juanOrder->number())
            ->assertDontSee($andresOrder->number());

        // Search by full customer email
        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => 'andres.katipunan@example.test']))
            ->assertOk()
            ->assertSee($andresOrder->number())
            ->assertSee($andres->email)
            ->assertDontSee($juanOrder->number())
            ->assertDontSee($mariaOrder->number());

        // Search by partial customer email
        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => 'katipunan@example.test']))
            ->assertOk()
            ->assertSee($andresOrder->number())
            ->assertDontSee($mariaOrder->number())
            ->assertDontSee($juanOrder->number());
    }

    public function test_admin_can_combine_status_and_date_range_filters_with_paginated_query_string(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::factory()->create([
            'name' => 'Elena Paginated',
            'email' => 'elena.paginated@example.test',
            'role' => 'customer',
        ]);

        $matchingOrders = collect();
        for ($i = 1; $i <= 18; $i++) {
            $timestamp = Carbon::parse(sprintf('2026-11-15 09:%02d:00', $i));
            $matchingOrders->push($this->createOrderForUser($customer, Order::PAID, $timestamp));
        }

        $wrongStatusOrder = $this->createOrderForUser(
            $customer,
            Order::PENDING,
            Carbon::parse('2026-11-15 10:00:00')
        );
        $beforeRangeOrder = $this->createOrderForUser(
            $customer,
            Order::PAID,
            Carbon::parse('2026-11-05 10:00:00')
        );
        $afterRangeOrder = $this->createOrderForUser(
            $customer,
            Order::PAID,
            Carbon::parse('2026-11-25 10:00:00')
        );

        $filters = [
            'status' => Order::PAID,
            'date_from' => '2026-11-10',
            'date_to' => '2026-11-20',
        ];

        $newestMatchingOrder = $matchingOrders->last();
        $oldestMatchingOrders = $matchingOrders->take(3);

        $pageOneResponse = $this->actingAs($admin)
            ->get(route('admin.orders.index', $filters))
            ->assertOk()
            ->assertSee($newestMatchingOrder->number())
            ->assertDontSee($oldestMatchingOrders->first()->number())
            ->assertDontSee($wrongStatusOrder->number())
            ->assertDontSee($beforeRangeOrder->number())
            ->assertDontSee($afterRangeOrder->number());

        $paginator = $pageOneResponse->viewData('orders');
        $this->assertSame(18, $paginator->total());
        $this->assertCount(15, $paginator->items());

        $pageTwoUrl = $paginator->url(2);
        $this->assertNotNull($pageTwoUrl);

        parse_str((string) parse_url($pageTwoUrl, PHP_URL_QUERY), $queryParams);
        $this->assertSame([
            'status' => Order::PAID,
            'date_from' => '2026-11-10',
            'date_to' => '2026-11-20',
            'page' => '2',
        ], $queryParams);

        $html = $pageOneResponse->getContent();
        $this->assertStringContainsString('page=2', $html);
        $this->assertStringContainsString('status=paid', $html);
        $this->assertStringContainsString('date_from=2026-11-10', $html);
        $this->assertStringContainsString('date_to=2026-11-20', $html);

        $pageTwoResponse = $this->actingAs($admin)
            ->get($pageTwoUrl)
            ->assertOk()
            ->assertDontSee($newestMatchingOrder->number())
            ->assertDontSee($wrongStatusOrder->number())
            ->assertDontSee($beforeRangeOrder->number())
            ->assertDontSee($afterRangeOrder->number());

        foreach ($oldestMatchingOrders as $olderOrder) {
            $pageTwoResponse->assertSee($olderOrder->number());
        }
    }

    public function test_admin_orders_shows_empty_filter_state_when_no_rows_match(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $existingOrder = $this->createOrderForUser(
            $customer,
            Order::PENDING,
            Carbon::parse('2026-11-15 12:00:00')
        );

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['status' => Order::SHIPPED]))
            ->assertOk()
            ->assertSee('No orders match your filters')
            ->assertSee('Clear filters')
            ->assertDontSee('No orders placed yet')
            ->assertDontSee($existingOrder->number());

        $this->actingAs($admin)
            ->get(route('admin.orders.index', [
                'search' => 'nobody@example.test',
                'status' => Order::COMPLETED,
                'date_from' => '2026-01-01',
                'date_to' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee('No orders match your filters')
            ->assertSee('Clear filters')
            ->assertDontSee('No orders placed yet')
            ->assertDontSee($existingOrder->number());
    }

    public function test_admin_order_endpoints_return_404_for_non_existent_order_id(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.orders.show', 999999))
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', 999999), ['status' => Order::PAID])
            ->assertNotFound();
    }

    private function createOrderForUser(User $user, string $status = Order::PENDING, ?Carbon $createdAt = null): Order
    {
        $order = Order::create([
            'user_id' => $user->id,
            'status' => $status,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'cod',
        ]);

        if ($createdAt !== null) {
            $order->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }

        return $order->fresh();
    }
}
