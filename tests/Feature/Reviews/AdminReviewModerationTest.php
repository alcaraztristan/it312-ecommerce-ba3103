<?php

namespace Tests\Feature\Reviews;

use App\Contracts\ReviewServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Reviews\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_is_redirected_to_login_on_admin_review_routes(): void
    {
        $review = Review::firstOrFail();

        $this->get(route('admin.reviews.index'))
            ->assertRedirect(route('login'));

        $this->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect(route('login'));
    }

    public function test_customer_receives_403_on_admin_review_routes(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $review = Review::firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.reviews.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('admin.reviews.toggle', $review))
            ->assertForbidden();

        $this->assertTrue($review->fresh()->is_approved);
    }

    public function test_admin_can_view_moderation_list_and_pagination(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::where('slug', 'sagada-coffee-500g')->firstOrFail();

        // Seeded DB has 2 reviews; add 19 more so total is 21 (> 20 per page)
        for ($i = 1; $i <= 19; $i++) {
            $reviewer = User::create([
                'name' => "Reviewer {$i}",
                'email' => "reviewer{$i}@shop.test",
                'password' => 'password',
                'role' => 'customer',
            ]);

            Review::create([
                'product_id' => $product->id,
                'user_id' => $reviewer->id,
                'rating' => 4,
                'comment' => "Paginated review {$i}",
                'is_approved' => $i % 2 === 0,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee(route('admin.dashboard'))
            ->assertSee('Moderate reviews')
            ->assertSee('Paginated review 19')
            ->assertSee('Visible')
            ->assertSee('Hidden')
            ->assertSee('?page=2');

        $this->actingAs($admin)
            ->get(route('admin.reviews.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Matapang at mabango. Sulit!');
    }

    public function test_admin_toggle_hides_and_restores_review_on_product_page_and_average_rating(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::where('slug', 'kapeng-barako-250g')->firstOrFail(); // seeded 5-star review
        $reviewer = User::create([
            'name' => 'Moderation Tester',
            'email' => 'modtester@shop.test',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $reviewer->id,
            'rating' => 3,
            'comment' => 'Temporary hidden review comment.',
            'is_approved' => true,
        ]);

        $reviewService = app(ReviewServiceInterface::class);
        $this->assertSame(4.0, $reviewService->getAverageRating($product->id));

        // Toggle once: hides the review
        $this->actingAs($admin)
            ->from(route('admin.reviews.index'))
            ->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect(route('admin.reviews.index'))
            ->assertSessionHas('status');

        $this->assertFalse($review->fresh()->is_approved);
        $this->assertSame(5.0, $reviewService->getAverageRating($product->id));

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertDontSee('Temporary hidden review comment.')
            ->assertSee('5 / 5 from 1 review(s)');

        // Toggle again: restores the review
        $this->actingAs($admin)
            ->from(route('admin.reviews.index'))
            ->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect(route('admin.reviews.index'))
            ->assertSessionHas('status');

        $this->assertTrue($review->fresh()->is_approved);
        $this->assertSame(4.0, $reviewService->getAverageRating($product->id));

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Temporary hidden review comment.')
            ->assertSee('4 / 5 from 2 review(s)');
    }
}
