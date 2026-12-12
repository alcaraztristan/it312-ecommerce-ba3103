<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Orders\Models\Order;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Stock history fixtures', 'slug' => 'stock-history-fixtures']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'History test coffee',
            'slug' => 'history-test-coffee',
            'price' => 220,
            'stock' => 25,
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.inventory.history', $this->product))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_read_stock_history(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->movement();

        $this->actingAs($customer)->get(route('admin.inventory.history', $this->product))
            ->assertForbidden()
            ->assertDontSee('History test coffee');
    }

    public function test_admin_sees_dates_signed_quantities_and_available_user_and_order_details(): void
    {
        $order = Order::create([
            'user_id' => $this->admin->id,
            'status' => Order::PENDING,
            'subtotal' => 440,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 440,
        ]);
        $this->movement(['change' => -2, 'reason' => 'sale', 'order_id' => $order->id]);
        $this->movement(['change' => 5, 'reason' => 'restock', 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->get(route('admin.inventory.history', $this->product))
            ->assertOk()
            ->assertSee('History test coffee')
            ->assertSee('2026-12-01 09:30:00')
            ->assertSee('Dates in UTC')
            ->assertSee('+5')
            ->assertSee('-2')
            ->assertSee('Restock')
            ->assertSee('Sale')
            ->assertSee($this->admin->name)
            ->assertSee($this->admin->email)
            ->assertSee($order->number())
            ->assertSee('Pending')
            ->assertSee('—');

        $this->assertSame(25, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_history_is_newest_first_with_a_consistent_order_for_matching_dates(): void
    {
        // Insert out of date order so sorting only by ID would fail.
        $this->movement(['reason' => 'restock', 'created_at' => '2026-12-03 10:00:00']);
        $this->movement(['reason' => 'sale', 'change' => -2, 'created_at' => '2026-12-01 10:00:00']);
        $this->movement(['reason' => 'adjustment', 'change' => -1, 'created_at' => '2026-12-04 10:00:00']);
        $this->movement(['reason' => 'cancel', 'created_at' => '2026-12-03 10:00:00']);

        $this->actingAs($this->admin)->get(route('admin.inventory.history', $this->product))
            ->assertOk()
            ->assertSeeInOrder(['Adjustment', 'Cancel', 'Restock', 'Sale']);
    }

    public function test_history_only_contains_the_requested_products_movements(): void
    {
        $other = $this->product->replicate()->fill(['name' => 'Other coffee', 'slug' => 'other-coffee']);
        $other->save();
        $this->movement(['reason' => 'selected-product-movement']);
        $this->movement(['product_id' => $other->id, 'reason' => 'unrelated-product-movement']);

        $this->actingAs($this->admin)->get(route('admin.inventory.history', $this->product))
            ->assertOk()
            ->assertSee('Selected-product-movement')
            ->assertDontSee('Unrelated-product-movement')
            ->assertDontSee('Other coffee');
    }

    public function test_product_without_movements_shows_an_empty_state(): void
    {
        $this->actingAs($this->admin)->get(route('admin.inventory.history', $this->product))
            ->assertOk()
            ->assertSee('No stock movements recorded for this product.')
            ->assertSee(route('admin.inventory.index'));
    }

    public function test_unknown_product_returns_not_found_for_admin(): void
    {
        $this->actingAs($this->admin)->get(route('admin.inventory.history', 999999))
            ->assertNotFound();
    }

    public function test_history_paginates_without_omitting_or_repeating_movements(): void
    {
        for ($i = 1; $i <= 26; $i++) {
            $this->movement(['reason' => sprintf('movement-%02d', $i)]);
        }

        $this->actingAs($this->admin)->get(route('admin.inventory.history', $this->product))
            ->assertOk()
            ->assertViewHas('movements', fn ($movements) => $movements->count() === 25 && $movements->total() === 26)
            ->assertSeeInOrder(['Movement-26', 'Movement-25', 'Movement-02'])
            ->assertDontSee('Movement-01')
            ->assertSee('page=2');

        $this->get(route('admin.inventory.history', ['product' => $this->product, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('movements', fn ($movements) => $movements->count() === 1)
            ->assertSee('Movement-01')
            ->assertDontSee('Movement-02')
            ->assertDontSee('Movement-26');
    }

    public function test_deleted_user_and_order_do_not_break_history(): void
    {
        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id, 'status' => Order::PENDING,
            'subtotal' => 220, 'discount' => 0, 'shipping_fee' => 0, 'total' => 220,
        ]);
        $movement = $this->movement(['user_id' => $user->id, 'order_id' => $order->id]);
        $order->delete();
        $user->delete();

        $this->actingAs($this->admin)->get(route('admin.inventory.history', $this->product))
            ->assertOk()
            ->assertSee('Restock')
            ->assertSee('—')
            ->assertDontSee($user->email)
            ->assertDontSee($order->number());

        $this->assertNull($movement->fresh()->user_id);
        $this->assertNull($movement->fresh()->order_id);
    }

    public function test_available_notes_are_displayed_as_escaped_text(): void
    {
        // The current schema has no notes column. Simulate optional recorded notes
        // without introducing the separate manual-correction feature.
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->text('notes')->nullable();
        });
        $movement = $this->movement();
        $notes = 'Delivery checked <script>alert("notes")</script>';
        DB::table('stock_movements')->where('id', $movement->id)->update(['notes' => $notes]);

        $this->actingAs($this->admin)->get(route('admin.inventory.history', $this->product))
            ->assertOk()
            ->assertSee($notes)
            ->assertDontSee('<script>alert("notes")</script>', false);
    }

    public function test_inventory_lists_a_history_link_for_each_product(): void
    {
        $this->actingAs($this->admin)->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee(route('admin.inventory.history', $this->product))
            ->assertSee('View history');
    }

    private function movement(array $attributes = []): StockMovement
    {
        return StockMovement::forceCreate([
            'product_id' => $this->product->id,
            'change' => 3,
            'reason' => 'restock',
            'created_at' => '2026-12-01 09:30:00',
            'updated_at' => '2026-12-01 09:30:00',
            ...$attributes,
        ]);
    }
}
