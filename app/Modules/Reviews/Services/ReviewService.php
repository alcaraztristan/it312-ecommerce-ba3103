<?php

namespace App\Modules\Reviews\Services;

use App\Contracts\OrderServiceInterface;
use App\Contracts\ReviewServiceInterface;
use App\Modules\Reviews\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ReviewService implements ReviewServiceInterface
{
    public function __construct(private ?OrderServiceInterface $orders = null) {}

    public function getAverageRating(int $productId): ?float
    {
        $average = Review::where('product_id', $productId)->where('is_approved', true)->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    /**
     * Return approved reviews for a product with reviewer details, newest first.
     *
     * @return Collection<int, Review>
     */
    public function getApprovedForProduct(int $productId): Collection
    {
        return Review::with('user')
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->latest()
            ->latest('id')
            ->get();
    }

    /**
     * Check whether the user has already submitted a review for the product.
     */
    public function hasUserReviewed(int $userId, int $productId): bool
    {
        return Review::where('product_id', $productId)
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Determine whether the user is eligible to review the product.
     */
    public function canUserReview(int $userId, int $productId): bool
    {
        return $this->orderService()->hasPurchased($userId, $productId)
            && ! $this->hasUserReviewed($userId, $productId);
    }

    /**
     * Persist a new approved review for a product.
     */
    public function createReview(int $userId, int $productId, int $rating, ?string $comment = null): Review
    {
        return Review::create([
            'product_id' => $productId,
            'user_id' => $userId,
            'rating' => $rating,
            'comment' => $comment,
            'is_approved' => true,
        ]);
    }

    /**
     * Return paginated reviews with user and product relations for admin moderation.
     */
    public function getAllForAdmin(int $perPage = 20): LengthAwarePaginator
    {
        return Review::with(['user', 'product'])
            ->latest()
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Flip a review's approval visibility and return the updated model.
     */
    public function toggleApproval(Review $review): Review
    {
        $review->update([
            'is_approved' => ! $review->is_approved,
        ]);

        return $review;
    }

    private function orderService(): OrderServiceInterface
    {
        return $this->orders ??= app(OrderServiceInterface::class);
    }
}
