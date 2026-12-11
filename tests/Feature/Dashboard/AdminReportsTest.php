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

    private function product(): Product
    {
        $category = Category::create(['name' => 'Report category', 'slug' => 'report-'.uniqid()]);

        return Product::create(['category_id' => $category->id, 'name' => 'Report product', 'slug' => 'report-product-'.uniqid(), 'price' => 10, 'stock' => 20, 'is_active' => true]);
    }

    private function createOrder(User $user, Product $product, string $status, int $quantity, float $total): void
    {
        $order = Order::create(['user_id' => $user->id, 'status' => $status, 'subtotal' => $total, 'discount' => 0, 'shipping_fee' => 0, 'total' => $total]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $quantity, 'unit_price' => 10]);
    }
}
