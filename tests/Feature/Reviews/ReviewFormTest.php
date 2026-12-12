<?php

namespace Tests\Feature\Reviews;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Reviews\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewFormTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_is_redirected_to_login_when_submitting_a_review(): void
    {
        $product = Product::firstOrFail();

        $this->post(route('reviews.store', $product), [
            'rating' => 5,
            'comment' => 'Great coffee!',
        ])->assertRedirect(route('login'));

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('log in');
    }

    public function test_authenticated_user_can_submit_a_valid_review(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $this->createOrderFor($customer, $product, Order::PAID);

        $response = $this->actingAs($customer)
            ->from(route('catalog.show', $product))
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Rich aroma and bold flavor.',
            ]);

        $response->assertRedirect(route('catalog.show', $product));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Rich aroma and bold flavor.',
            'is_approved' => true,
        ]);
    }

    public function test_invalid_ratings_return_validation_errors(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $this->createOrderFor($customer, $product, Order::PAID);

        $invalidPayloads = [
            ['rating' => 0, 'comment' => 'Too low'],
            ['rating' => 6, 'comment' => 'Too high'],
            ['comment' => 'Missing rating'],
            ['rating' => 'abc', 'comment' => 'Non-numeric'],
        ];

        foreach ($invalidPayloads as $payload) {
            $response = $this->actingAs($customer)
                ->from(route('catalog.show', $product))
                ->post(route('reviews.store', $product), $payload);

            $response->assertRedirect(route('catalog.show', $product));
            $response->assertSessionHasErrors('rating');
        }

        $this->assertSame(0, Review::where('product_id', $product->id)->count());
    }

    public function test_product_page_displays_approved_review_and_updated_average(): void
    {
        $product = Product::firstOrFail(); // seeded with one 5-star review from customer@shop.test
        $reviewer = User::create([
            'name' => 'Maria Clara',
            'email' => 'maria@shop.test',
            'password' => 'password',
            'role' => 'customer',
        ]);
        $this->createOrderFor($reviewer, $product, Order::PAID);

        $this->actingAs($reviewer)
            ->from(route('catalog.show', $product))
            ->post(route('reviews.store', $product), [
                'rating' => 4,
                'comment' => 'Balanced roast, arrived fresh.',
            ])
            ->assertRedirect(route('catalog.show', $product))
            ->assertSessionHasNoErrors();

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('4.5 / 5 from 2 review(s)')
            ->assertSee('Maria Clara')
            ->assertSee('Balanced roast, arrived fresh.');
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
