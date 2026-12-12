<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartStockTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_combined_quantity_cannot_exceed_stock(): void
    {
        // Arrange: prepare a customer, stock and an existing cart item.
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $product->update(['stock' => 5]);

        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        // Act: the customer tries to add 3 more.
        $response = $this->actingAs($customer)
            ->from(route('catalog.show', $product))
            ->post(route('cart.add', $product), [
                'quantity' => 3,
            ]);

        // Assert: the request fails and existing data stays unchanged.
        $response->assertRedirect(route('catalog.show', $product));
        $response->assertSessionHasErrors('quantity');

        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame(5, $product->fresh()->stock);
    }
    
            public function test_customer_can_add_an_available_quantity(): void
        {
            $customer = User::where('email', 'customer@shop.test')->firstOrFail();
            $product = Product::firstOrFail();

            $product->update(['stock' => 5]);

            $this->actingAs($customer)
                ->post(route('cart.add', $product), ['quantity' => 2])
                ->assertRedirect(route('cart.index'))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('cart_items', [
                'user_id' => $customer->id,
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

            $this->assertSame(5, $product->fresh()->stock);
        }
        public function test_combined_quantity_can_equal_available_stock(): void
        {
            $customer = User::where('email', 'customer@shop.test')->firstOrFail();
            $product = Product::firstOrFail();

            $product->update(['stock' => 5]);

            $item = CartItem::create([
                'user_id' => $customer->id,
                'product_id' => $product->id,
                'quantity' => 3,
            ]);

            $this->actingAs($customer)
                ->post(route('cart.add', $product), ['quantity' => 2])
                ->assertRedirect(route('cart.index'))
                ->assertSessionHasNoErrors();

            $this->assertSame(5, $item->fresh()->quantity);
            $this->assertDatabaseCount('cart_items', 1);
            $this->assertSame(5, $product->fresh()->stock);
        }
}