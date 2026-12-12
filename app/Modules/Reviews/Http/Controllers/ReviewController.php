<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Reviews\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(private OrderServiceInterface $orders) {}

    /**
     * Store a newly created review for the given product.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $userId = $request->user()->id;

        if (! $this->orders->hasPurchased($userId, $product->id)) {
            abort(403, 'Only verified buyers can review this product.');
        }

        $alreadyReviewed = Review::where('product_id', $product->id)
            ->where('user_id', $userId)
            ->exists();

        if ($alreadyReviewed) {
            return back()->withErrors([
                'review' => 'You have already reviewed this product.',
            ]);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        Review::create([
            'product_id' => $product->id,
            'user_id' => $userId,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'is_approved' => true,
        ]);

        return back()->with('status', 'Thank you! Your review has been submitted.');
    }
}
