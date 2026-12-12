<?php

namespace Tests\Feature\Reviews;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Reviews\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewEligibilityTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_non_buyer_receives_403_and_form_is_hidden(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();

        $this->actingAs($customer)
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Trying to review without buying.',
            ])
            ->assertForbidden();

        $this->assertSame(0, Review::where('product_id', $product->id)->count());

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Only verified buyers can write a review for this product.')
            ->assertDontSee(route('reviews.store', $product))
            ->assertDontSee('Submit review');
    }

    public function test_pending_and_cancelled_order_users_receive_403_and_form_is_hidden(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();

        foreach ([Order::PENDING, Order::CANCELLED] as $index => $status) {
            $user = User::create([
                'name' => 'Buyer '.$index,
                'email' => "buyer-{$status}@shop.test",
                'password' => 'password',
                'role' => 'customer',
            ]);
            $this->createOrderFor($user, $product, $status);

            $this->actingAs($user)
                ->post(route('reviews.store', $product), [
                    'rating' => 4,
                    'comment' => "Order is {$status}.",
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('catalog.show', $product))
                ->assertOk()
                ->assertSee('Only verified buyers can write a review for this product.')
                ->assertDontSee(route('reviews.store', $product));
        }

        $this->assertSame(0, Review::where('product_id', $product->id)->count());
    }

    public function test_paid_buyer_succeeds_once_and_duplicate_post_is_rejected_cleanly(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $this->createOrderFor($customer, $product, Order::PAID);

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee(route('reviews.store', $product))
            ->assertSee('Submit review');

        $this->actingAs($customer)
            ->from(route('catalog.show', $product))
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => 'First verified review.',
            ])
            ->assertRedirect(route('catalog.show', $product))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertSame(1, Review::where('product_id', $product->id)->where('user_id', $customer->id)->count());

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('You have already reviewed this product.')
            ->assertDontSee(route('reviews.store', $product))
            ->assertDontSee('Submit review');

        $this->actingAs($customer)
            ->from(route('catalog.show', $product))
            ->post(route('reviews.store', $product), [
                'rating' => 2,
                'comment' => 'Duplicate attempt.',
            ])
            ->assertRedirect(route('catalog.show', $product))
            ->assertSessionHasErrors('review');

        $this->assertSame(1, Review::where('product_id', $product->id)->where('user_id', $customer->id)->count());
        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'First verified review.',
        ]);
    }

    private function createOrderFor(User $user, Product $product, string $status): Order
    {
        $order = Order::create([
            'user_id' => $user->id,
            'status' => $status,
            'subtotal' => $product->price,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => $product->price,
            'payment_method' => 'cod',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => $product->price,
        ]);

        return $order;
    }
}
