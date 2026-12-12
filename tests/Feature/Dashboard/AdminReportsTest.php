<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_dashboard_and_sales_report_figures_match_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $product = $this->product();
        $this->createOrder($customer, $product, Order::PAID, 2, 50);
        $this->createOrder($customer, $product, Order::PENDING, 1, 20);
        $this->createOrder($customer, $product, Order::CANCELLED, 8, 80);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('₱70.00')->assertSee('3 sold')
            ->assertSee('paid')->assertSee('pending')->assertSee('cancelled');

        $this->actingAs($admin)->get(route('admin.reports.sales', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()->assertSee('₱70.00')->assertSee('2');
    }

    public function test_customer_is_forbidden_from_reports_and_csv_export_is_available_to_admin(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($customer)->get(route('admin.reports.sales'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.reports.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_dashboard_charts_last_thirty_days_with_zero_days_and_excludes_cancelled_orders(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 12)->setTime(12, 0));

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $product = $this->product();

        $this->createOrder($customer, $product, Order::PAID, 1, 300, '2026-11-12 23:59:59');
        $this->createOrder($customer, $product, Order::PAID, 1, 25, '2026-11-13 00:00:00');
        $this->createOrder($customer, $product, Order::PAID, 1, 120, '2026-12-12 09:00:00');
        $this->createOrder($customer, $product, Order::PENDING, 1, 85, '2026-12-12 10:00:00');
        $this->createOrder($customer, $product, Order::CANCELLED, 1, 450, '2026-12-12 11:00:00');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee('Daily sales')
            ->assertSee('daily-sales-chart')
            ->assertSee('chart.umd.min.js')
            ->assertSee('View daily sales data');

        $dailySales = $response->viewData('dailySales');
        $this->assertCount(30, $dailySales);
        $this->assertSame('2026-11-13', array_key_first($dailySales));
        $this->assertSame('2026-12-12', array_key_last($dailySales));
        $this->assertSame(25.0, $dailySales['2026-11-13']);
        $this->assertSame(0.0, $dailySales['2026-12-11']);
        $this->assertSame(205.0, $dailySales['2026-12-12']);
    }

    public function test_sales_report_compares_aov_with_the_immediately_preceding_inclusive_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $product = $this->product();

        $this->createOrder($customer, $product, Order::PAID, 1, 900, '2026-11-28 23:59:59');
        $this->createOrder($customer, $product, Order::PAID, 1, 60, '2026-11-29 00:00:00');
        $this->createOrder($customer, $product, Order::PENDING, 1, 100, '2026-12-01 23:59:59');
        $this->createOrder($customer, $product, Order::CANCELLED, 1, 500, '2026-11-30 12:00:00');
        $this->createOrder($customer, $product, Order::PAID, 1, 90, '2026-12-02 00:00:00');
        $this->createOrder($customer, $product, Order::PAID, 1, 150, '2026-12-04 23:59:59');
        $this->createOrder($customer, $product, Order::PAID, 1, 500, '2026-12-05 00:00:00');

        $response = $this->actingAs($admin)->get(route('admin.reports.sales', [
            'from' => '2026-12-02',
            'to' => '2026-12-04',
        ]));

        $response->assertOk()
            ->assertViewHas('previousPeriod', [
                'from' => '2026-11-29',
                'to' => '2026-12-01',
                'average_order_value' => 80.0,
            ])
            ->assertSee('Previous average order value')
            ->assertSee('40.00 higher than the previous period.');
        $this->assertSame(120.0, $response->viewData('summary')['average_order_value']);
    }

    public function test_sales_report_shows_when_the_previous_period_has_no_qualifying_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $product = $this->product();
        $this->createOrder($customer, $product, Order::CANCELLED, 1, 500, '2026-12-01 12:00:00');
        $this->createOrder($customer, $product, Order::PAID, 1, 120, '2026-12-02 12:00:00');

        $this->actingAs($admin)->get(route('admin.reports.sales', [
            'from' => '2026-12-02',
            'to' => '2026-12-02',
        ]))->assertOk()
            ->assertViewHas('previousPeriod', [
                'from' => '2026-12-01',
                'to' => '2026-12-01',
                'average_order_value' => null,
            ])
            ->assertSee('No orders in the previous period.')
            ->assertDontSee('Previous average order value');
    }

    public function test_sales_report_requires_both_dates_for_the_comparison(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.reports.sales', ['from' => '2026-12-02']))
            ->assertOk()
            ->assertSee('Select both dates to compare with the previous period.')
            ->assertDontSee('Previous average order value');
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'Report category', 'slug' => 'report-'.uniqid()]);

        return Product::create(['category_id' => $category->id, 'name' => 'Report product', 'slug' => 'report-product-'.uniqid(), 'price' => 10, 'stock' => 20, 'is_active' => true]);
    }

    private function createOrder(User $user, Product $product, string $status, int $quantity, float $total, ?string $createdAt = null): void
    {
        $order = new Order(['user_id' => $user->id, 'status' => $status, 'subtotal' => $total, 'discount' => 0, 'shipping_fee' => 0, 'total' => $total]);
        if ($createdAt !== null) {
            $order->created_at = $createdAt;
        }
        $order->save();
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $quantity, 'unit_price' => 10]);
    }
}
