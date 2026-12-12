<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_owner_can_remove_their_cart_item(): void
    {
        $owner = User::factory()->create();
        $product = Product::firstOrFail();
        $stockBefore = $product->stock;

        $item = CartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($owner)
            ->delete(route('cart.remove', $item))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cart_items', [
            'id' => $item->id,
        ]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Your cart is empty.')
            ->assertSee('Continue shopping');

        $this->assertSame($stockBefore, $product->fresh()->stock);
    }

    public function test_customer_cannot_remove_another_customers_item(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $product = Product::firstOrFail();

        $item = CartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->actingAs($otherCustomer)
            ->delete(route('cart.remove', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'user_id' => $owner->id,
            'quantity' => 3,
        ]);
    }
    public function test_removing_one_item_preserves_the_other_and_updates_subtotal(): void
{
    $owner = User::factory()->create();
    $firstProduct = Product::firstOrFail();
    $secondProduct = Product::where('id', '!=', $firstProduct->id)
        ->firstOrFail();

    $secondProduct->update(['price' => 100]);

    $itemToRemove = CartItem::create([
        'user_id' => $owner->id,
        'product_id' => $firstProduct->id,
        'quantity' => 2,
    ]);

    $remainingItem = CartItem::create([
        'user_id' => $owner->id,
        'product_id' => $secondProduct->id,
        'quantity' => 3,
    ]);

    $this->actingAs($owner)
        ->delete(route('cart.remove', $itemToRemove))
        ->assertRedirect(route('cart.index'));

    $this->assertDatabaseMissing('cart_items', [
        'id' => $itemToRemove->id,
    ]);

    $this->assertDatabaseHas('cart_items', [
        'id' => $remainingItem->id,
        'quantity' => 3,
    ]);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee($secondProduct->name)
        ->assertDontSee($firstProduct->name)
        ->assertSee('₱300.00');
}
public function test_guest_cannot_remove_a_cart_item(): void
{
    $owner = User::factory()->create();
    $product = Product::firstOrFail();

    $item = CartItem::create([
        'user_id' => $owner->id,
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    $this->delete(route('cart.remove', $item))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('cart_items', [
        'id' => $item->id,
        'quantity' => 2,
    ]);
}
}
