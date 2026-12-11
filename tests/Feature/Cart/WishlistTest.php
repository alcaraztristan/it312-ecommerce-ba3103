<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\WishlistItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customer_can_save_a_product(): void
    {
        $customer = User::factory()->create();
        $product = Product::firstOrFail();
        $stockBefore = $product->stock;

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Save to wishlist');

        $this->from(route('catalog.show', $product))
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect(route('catalog.show', $product))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee($product->name);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Remove from wishlist');

        $this->assertSame($stockBefore, $product->fresh()->stock);
    }

    public function test_customer_can_remove_a_saved_product(): void
    {
        $customer = User::factory()->create();
        $product = Product::firstOrFail();

        $item = WishlistItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->from(route('wishlist.index'))
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect(route('wishlist.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('wishlist_items', [
            'id' => $item->id,
        ]);

        $this->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Your wishlist is empty.');

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Save to wishlist');
    }
    public function test_customer_sees_only_their_own_wishlist(): void
{
    $customer = User::factory()->create();
    $otherCustomer = User::factory()->create();

    $ownProduct = Product::firstOrFail();
    $otherProduct = Product::where('id', '!=', $ownProduct->id)
        ->firstOrFail();

    WishlistItem::create([
        'user_id' => $customer->id,
        'product_id' => $ownProduct->id,
    ]);

    WishlistItem::create([
        'user_id' => $otherCustomer->id,
        'product_id' => $otherProduct->id,
    ]);

    $this->actingAs($customer)
        ->get(route('wishlist.index'))
        ->assertOk()
        ->assertSee($ownProduct->name)
        ->assertDontSee($otherProduct->name);
}
public function test_toggling_does_not_change_another_customers_saved_item(): void
{
    $customer = User::factory()->create();
    $otherCustomer = User::factory()->create();
    $product = Product::firstOrFail();

    $otherItem = WishlistItem::create([
        'user_id' => $otherCustomer->id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($customer)
        ->from(route('catalog.show', $product))
        ->post(route('wishlist.toggle', $product))
        ->assertRedirect(route('catalog.show', $product));

    $this->assertDatabaseHas('wishlist_items', [
        'user_id' => $customer->id,
        'product_id' => $product->id,
    ]);

    $this->assertDatabaseHas('wishlist_items', [
        'id' => $otherItem->id,
    ]);

    $this->post(route('wishlist.toggle', $product))
        ->assertRedirect(route('catalog.show', $product));

    $this->assertDatabaseMissing('wishlist_items', [
        'user_id' => $customer->id,
        'product_id' => $product->id,
    ]);

    $this->assertDatabaseHas('wishlist_items', [
        'id' => $otherItem->id,
        'user_id' => $otherCustomer->id,
        'product_id' => $product->id,
    ]);
}
public function test_guests_must_log_in_to_use_the_wishlist(): void
{
    $product = Product::firstOrFail();

    $this->get(route('catalog.show', $product))
        ->assertOk()
        ->assertSee('Log in to save to your wishlist');

    $this->get(route('wishlist.index'))
        ->assertRedirect(route('login'));

    $this->post(route('wishlist.toggle', $product))
        ->assertRedirect(route('login'));

    $this->assertDatabaseCount('wishlist_items', 0);
}
public function test_active_out_of_stock_product_can_be_saved(): void
{
    $customer = User::factory()->create();
    $product = Product::firstOrFail();

    $product->update([
        'is_active' => true,
        'stock' => 0,
    ]);

    $this->actingAs($customer)
        ->from(route('catalog.show', $product))
        ->post(route('wishlist.toggle', $product))
        ->assertRedirect(route('catalog.show', $product))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('wishlist_items', [
        'user_id' => $customer->id,
        'product_id' => $product->id,
    ]);

    $this->assertSame(0, $product->fresh()->stock);
}
public function test_inactive_product_cannot_be_newly_saved(): void
{
    $customer = User::factory()->create();
    $product = Product::firstOrFail();

    $product->update(['is_active' => false]);

    $this->actingAs($customer)
        ->post(route('wishlist.toggle', $product))
        ->assertNotFound();

    $this->assertDatabaseMissing('wishlist_items', [
        'user_id' => $customer->id,
        'product_id' => $product->id,
    ]);
}
}