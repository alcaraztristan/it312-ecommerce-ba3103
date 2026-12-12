<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartQuantityTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customer_cannot_update_another_customers_cart_item(): void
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
            ->patch(route('cart.update', $item), [
                'quantity' => 2,
            ])
            ->assertForbidden();

        $this->assertSame(3, $item->fresh()->quantity);
    }

                public function test_owner_can_update_quantity_and_subtotal(): void
            {
                $owner = User::factory()->create();
                $product = Product::firstOrFail();

                $product->update(['stock' => 5, 'price' => 100]);

                $item = CartItem::create([
                    'user_id' => $owner->id,
                    'product_id' => $product->id,
                    'quantity' => 3,
                ]);

                $this->actingAs($owner)
                    ->patch(route('cart.update', $item), ['quantity' => 2])
                    ->assertRedirect(route('cart.index'))
                    ->assertSessionHasNoErrors()
                    ->assertSessionHas('success');

                $this->assertSame(2, $item->fresh()->quantity);

                $this->get(route('cart.index'))
                    ->assertOk()
                    ->assertSee('Subtotal:')
                    ->assertSee('₱200.00');

                $this->assertSame(5, $product->fresh()->stock);
            }

                    public function test_update_cannot_exceed_available_stock(): void
        {
            $owner = User::factory()->create();
            $product = Product::firstOrFail();

            $product->update(['stock' => 5]);

            $item = CartItem::create([
                'user_id' => $owner->id,
                'product_id' => $product->id,
                'quantity' => 3,
            ]);

            $this->actingAs($owner)
                ->from(route('cart.index'))
                ->patch(route('cart.update', $item), ['quantity' => 6])
                ->assertRedirect(route('cart.index'))
                ->assertSessionHasErrors('quantity');

            $this->assertSame(3, $item->fresh()->quantity);
            $this->assertSame(5, $product->fresh()->stock);
        }

                public function test_invalid_quantities_are_rejected(): void
        {
            $owner = User::factory()->create();
            $product = Product::firstOrFail();

            $product->update(['stock' => 5]);

            $item = CartItem::create([
                'user_id' => $owner->id,
                'product_id' => $product->id,
                'quantity' => 3,
            ]);

            $invalidInputs = [
                [],
                ['quantity' => null],
                ['quantity' => 0],
                ['quantity' => -1],
                ['quantity' => 1.5],
                ['quantity' => 'abc'],
            ];

            foreach ($invalidInputs as $data) {
                $this->actingAs($owner)
                    ->from(route('cart.index'))
                    ->patch(route('cart.update', $item), $data)
                    ->assertRedirect(route('cart.index'))
                    ->assertSessionHasErrors('quantity');

                $this->assertSame(3, $item->fresh()->quantity);
            }
        }
}