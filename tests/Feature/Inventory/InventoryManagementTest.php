<?php

namespace Tests\Feature\Inventory;

use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_order_deduction_cancel_restore_and_low_stock_event(): void
    {
        Event::fake([StockLow::class]);
        config(['inventory.low_stock_threshold' => 5]);
        $product = $this->product(7);
        $order = $this->orderWithProduct($product, 3);
        $inventory = app(InventoryService::class);

        $inventory->deductStock($order);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'reason' => 'sale', 'change' => -3]);
        Event::assertDispatched(StockLow::class, fn (StockLow $event) => $event->product->is($product));

        $inventory->restoreStock($order);
        $inventory->restoreStock($order);
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('reason', 'cancel')->count());
    }

    public function test_admin_can_restock_and_customer_cannot_access_inventory(): void
    {
        $product = $this->product(2);
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('admin.inventory.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.inventory.restock', $product), ['quantity' => 5])->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id, 'user_id' => $admin->id, 'reason' => 'restock', 'change' => 5,
        ]);
    }

    private function product(int $stock): Product
    {
        $category = Category::create(['name' => 'Test', 'slug' => 'test-'.uniqid()]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Test product',
            'slug' => 'test-product-'.uniqid(),
            'price' => 10,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }

    private function orderWithProduct(Product $product, int $quantity): Order
    {
        $user = User::factory()->create();
        $order = Order::create(['user_id' => $user->id, 'status' => Order::PENDING, 'subtotal' => 30, 'discount' => 0, 'shipping_fee' => 0, 'total' => 30]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $quantity, 'unit_price' => 10]);

        return $order->load('items');
    }
}
