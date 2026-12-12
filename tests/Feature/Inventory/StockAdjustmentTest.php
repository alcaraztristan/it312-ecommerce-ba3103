<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Stock adjustment fixtures', 'slug' => 'stock-adjustment-fixtures']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Adjustment test coffee',
            'slug' => 'adjustment-test-coffee',
            'price' => 220,
            'stock' => 10,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_increase_stock_and_movement_saves_explanation_and_actor(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust', $this->product), [
                'change' => 5,
                'explanation' => 'Counted five extra units during inventory review.',
            ])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(15, $this->product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'change' => 5,
            'reason' => 'adjustment',
            'notes' => 'Counted five extra units during inventory review.',
        ]);
    }

    public function test_admin_can_decrease_stock_when_result_stays_at_or_above_zero(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust', $this->product), [
                'change' => -10,
                'explanation' => 'Ten damaged units were removed.',
            ])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(0, $this->product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'change' => -10,
            'reason' => 'adjustment',
            'notes' => 'Ten damaged units were removed.',
        ]);
    }

    public function test_adjustment_that_would_reduce_stock_below_zero_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust', $this->product), [
                'change' => -11,
                'explanation' => 'Trying to remove too many units.',
            ])
            ->assertSessionHasErrors('change');

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $this->product->id,
            'reason' => 'adjustment',
        ]);
    }

    public function test_adjustment_requires_a_nonzero_change_and_explanation(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust', $this->product), ['change' => 0])
            ->assertSessionHasErrors(['change', 'explanation']);

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $this->product->id,
            'reason' => 'adjustment',
        ]);
    }

    public function test_only_admins_can_submit_stock_adjustments(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->post(route('admin.inventory.adjust', $this->product), [
                'change' => 1,
                'explanation' => 'Unauthorized adjustment.',
            ])
            ->assertForbidden();

        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_guest_is_redirected_from_stock_adjustments(): void
    {
        $this->post(route('admin.inventory.adjust', $this->product), [
            'change' => 1,
            'explanation' => 'Guest adjustment.',
        ])->assertRedirect(route('login'));

        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_inventory_form_shows_adjustment_fields(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee(route('admin.inventory.adjust', $this->product))
            ->assertSee('name="change"', false)
            ->assertSee('name="explanation"', false);
    }
}
