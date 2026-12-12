<?php

namespace Tests\Feature\Reviews;

use App\Contracts\ReviewServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Reviews\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewsIntegrationMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_non_buyers_and_unpaid_order_users_receive_403_and_form_is_hidden(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $otherProduct = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();

        $noOrderCustomer = $this->createCustomer('no-order@shop.test');
        $pendingCustomer = $this->createCustomer('pending-order@shop.test');
        $cancelledCustomer = $this->createCustomer('cancelled-order@shop.test');
        $otherProductBuyer = $this->createCustomer('other-product-buyer@shop.test');

        $this->createOrderFor($pendingCustomer, $product, Order::PENDING);
        $this->createOrderFor($cancelledCustomer, $product, Order::CANCELLED);
        $this->createOrderFor($otherProductBuyer, $otherProduct, Order::PAID);

        foreach ([$noOrderCustomer, $pendingCustomer, $cancelledCustomer, $otherProductBuyer] as $user) {
            $this->actingAs($user)
                ->post(route('reviews.store', $product), [
                    'rating' => 5,
                    'comment' => 'Should be rejected for non-buyers.',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('catalog.show', $product))
                ->assertOk()
                ->assertSee('Only verified buyers can write a review for this product.')
                ->assertDontSee(route('reviews.store', $product))
                ->assertDontSee('Submit review');
        }

        $this->assertSame(0, Review::where('product_id', $product->id)->count());
    }

    public function test_verified_buyer_can_review_once_and_duplicate_review_is_rejected(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();

        foreach ([Order::PAID, Order::SHIPPED, Order::COMPLETED] as $index => $status) {
            $buyer = $this->createCustomer("verified-{$status}-{$index}@shop.test");
            $this->createOrderFor($buyer, $product, $status);

            $this->actingAs($buyer)
                ->from(route('catalog.show', $product))
                ->post(route('reviews.store', $product), [
                    'rating' => 5,
                    'comment' => "Verified {$status} purchase review.",
                ])
                ->assertRedirect(route('catalog.show', $product))
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status');

            $this->actingAs($buyer)
                ->get(route('catalog.show', $product))
                ->assertOk()
                ->assertSee('You have already reviewed this product.')
                ->assertDontSee(route('reviews.store', $product));

            $this->actingAs($buyer)
                ->from(route('catalog.show', $product))
                ->post(route('reviews.store', $product), [
                    'rating' => 1,
                    'comment' => 'Duplicate submission must be rejected.',
                ])
                ->assertRedirect(route('catalog.show', $product))
                ->assertSessionHasErrors('review');

            $this->assertSame(
                1,
                Review::where('product_id', $product->id)->where('user_id', $buyer->id)->count()
            );
            $this->assertDatabaseHas('reviews', [
                'product_id' => $product->id,
                'user_id' => $buyer->id,
                'rating' => 5,
                'comment' => "Verified {$status} purchase review.",
                'is_approved' => true,
            ]);
        }
    }

    public function test_hidden_review_is_excluded_from_product_page_and_average_rating(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();

        $buyerOne = $this->createCustomer('matrix-buyer-1@shop.test');
        $buyerTwo = $this->createCustomer('matrix-buyer-2@shop.test');

        $this->createOrderFor($buyerOne, $product, Order::PAID);
        $this->createOrderFor($buyerTwo, $product, Order::COMPLETED);

        $this->actingAs($buyerOne)
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Excellent beans and aroma.',
            ])
            ->assertRedirect();

        $this->actingAs($buyerTwo)
            ->post(route('reviews.store', $product), [
                'rating' => 2,
                'comment' => 'Packaging arrived slightly dented.',
            ])
            ->assertRedirect();

        $reviewService = app(ReviewServiceInterface::class);
        $this->assertSame(3.5, $reviewService->getAverageRating($product->id));

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('3.5 / 5 from 2 review(s)')
            ->assertSee('Excellent beans and aroma.')
            ->assertSee('Packaging arrived slightly dented.');

        $secondReview = Review::where('product_id', $product->id)
            ->where('user_id', $buyerTwo->id)
            ->firstOrFail();

        // Hide the 2-star review via admin moderation
        $this->actingAs($admin)
            ->from(route('admin.reviews.index'))
            ->patch(route('admin.reviews.toggle', $secondReview))
            ->assertRedirect(route('admin.reviews.index'))
            ->assertSessionHas('status');

        $this->assertFalse($secondReview->fresh()->is_approved);
        $this->assertSame(5.0, $reviewService->getAverageRating($product->id));

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('5 / 5 from 1 review(s)')
            ->assertSee('Excellent beans and aroma.')
            ->assertDontSee('Packaging arrived slightly dented.');

        // Hide the remaining review so none are approved
        $firstReview = Review::where('product_id', $product->id)
            ->where('user_id', $buyerOne->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.reviews.index'))
            ->patch(route('admin.reviews.toggle', $firstReview))
            ->assertRedirect(route('admin.reviews.index'));

        $this->assertNull($reviewService->getAverageRating($product->id));

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('No reviews yet.')
            ->assertDontSee('Excellent beans and aroma.');
    }

    private function createCustomer(string $email): User
    {
        return User::create([
            'name' => explode('@', $email)[0],
            'email' => $email,
            'password' => 'password',
            'role' => 'customer',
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
