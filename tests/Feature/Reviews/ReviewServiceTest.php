<?php

namespace Tests\Feature\Reviews;

use App\Contracts\ReviewServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private ReviewService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ReviewService::class);
    }

    public function test_get_average_rating_keeps_contract_behavior(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $buyerOne = $this->createCustomer('avg1@shop.test');
        $buyerTwo = $this->createCustomer('avg2@shop.test');
        $buyerThree = $this->createCustomer('avg3@shop.test');

        $this->assertNull($this->service->getAverageRating($product->id));

        $this->service->createReview($buyerOne->id, $product->id, 5, 'Great');
        $this->service->createReview($buyerTwo->id, $product->id, 4, 'Good');
        $hidden = $this->service->createReview($buyerThree->id, $product->id, 1, 'Hidden');
        $this->service->toggleApproval($hidden);

        $this->assertSame(4.5, $this->service->getAverageRating($product->id));
        $this->assertSame(4.5, app(ReviewServiceInterface::class)->getAverageRating($product->id));
    }

    public function test_get_approved_for_product_returns_only_approved_reviews_with_user(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $otherProduct = Product::where('slug', 'tablea-chocolate-200g')->firstOrFail();
        $buyerOne = $this->createCustomer('approved1@shop.test');
        $buyerTwo = $this->createCustomer('approved2@shop.test');

        $approved = $this->service->createReview($buyerOne->id, $product->id, 5, 'Visible review');
        $hidden = $this->service->createReview($buyerTwo->id, $product->id, 2, 'Hidden review');
        $this->service->toggleApproval($hidden);
        $this->service->createReview($buyerOne->id, $otherProduct->id, 4, 'Other product review');

        $reviews = $this->service->getApprovedForProduct($product->id);

        $this->assertCount(1, $reviews);
        $this->assertSame($approved->id, $reviews->first()->id);
        $this->assertTrue($reviews->first()->relationLoaded('user'));
        $this->assertSame($buyerOne->name, $reviews->first()->user->name);
    }

    public function test_has_user_reviewed_detects_existing_reviews_even_when_hidden(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $customer = $this->createCustomer('reviewed@shop.test');

        $this->assertFalse($this->service->hasUserReviewed($customer->id, $product->id));

        $review = $this->service->createReview($customer->id, $product->id, 4, 'Nice');

        $this->assertTrue($this->service->hasUserReviewed($customer->id, $product->id));

        $this->service->toggleApproval($review);

        $this->assertTrue($this->service->hasUserReviewed($customer->id, $product->id));
    }

    public function test_can_user_review_requires_paid_purchase_and_no_prior_review(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $nonBuyer = $this->createCustomer('nonbuyer@shop.test');
        $pendingBuyer = $this->createCustomer('pending@shop.test');
        $paidBuyer = $this->createCustomer('paid@shop.test');

        $this->createOrderFor($pendingBuyer, $product, Order::PENDING);
        $this->createOrderFor($paidBuyer, $product, Order::PAID);

        $this->assertFalse($this->service->canUserReview($nonBuyer->id, $product->id));
        $this->assertFalse($this->service->canUserReview($pendingBuyer->id, $product->id));
        $this->assertTrue($this->service->canUserReview($paidBuyer->id, $product->id));

        $this->service->createReview($paidBuyer->id, $product->id, 5, 'Verified purchase');

        $this->assertFalse($this->service->canUserReview($paidBuyer->id, $product->id));
    }

    public function test_create_review_persists_approved_review_with_optional_comment(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $buyer = $this->createCustomer('creator@shop.test');

        $review = $this->service->createReview($buyer->id, $product->id, 5, null);

        $this->assertInstanceOf(Review::class, $review);
        $this->assertTrue($review->is_approved);
        $this->assertNull($review->comment);
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'rating' => 5,
            'comment' => null,
            'is_approved' => true,
        ]);
    }

    public function test_get_all_for_admin_paginates_all_reviews_with_relations(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $buyer = $this->createCustomer('adminlist@shop.test');
        $hidden = $this->service->createReview($buyer->id, $product->id, 3, 'Moderated review');
        $this->service->toggleApproval($hidden);

        // Seeded DB has 2 reviews + 1 created above = 3 total reviews
        $pageOne = $this->service->getAllForAdmin(2);

        $this->assertSame(3, $pageOne->total());
        $this->assertCount(2, $pageOne->items());
        $this->assertTrue($pageOne->first()->relationLoaded('user'));
        $this->assertTrue($pageOne->first()->relationLoaded('product'));
    }

    public function test_toggle_approval_flips_visibility_and_persists_change(): void
    {
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();
        $buyer = $this->createCustomer('toggle@shop.test');
        $review = $this->service->createReview($buyer->id, $product->id, 5, 'Toggle me');

        $this->assertTrue($review->is_approved);

        $toggledHidden = $this->service->toggleApproval($review);
        $this->assertFalse($toggledHidden->is_approved);
        $this->assertFalse($review->fresh()->is_approved);

        $toggledVisible = $this->service->toggleApproval($toggledHidden);
        $this->assertTrue($toggledVisible->is_approved);
        $this->assertTrue($review->fresh()->is_approved);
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
