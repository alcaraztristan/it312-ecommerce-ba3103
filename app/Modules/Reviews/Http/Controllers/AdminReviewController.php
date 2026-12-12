<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    /**
     * Display a paginated list of all reviews for admin moderation.
     */
    public function index(): View
    {
        $reviews = Review::with(['user', 'product'])
            ->latest()
            ->latest('id')
            ->paginate(20);

        return view('reviews::admin.index', compact('reviews'));
    }

    /**
     * Toggle the approval visibility of a review.
     */
    public function toggle(Review $review): RedirectResponse
    {
        $review->is_approved = ! $review->is_approved;
        $review->save();

        $message = $review->is_approved
            ? 'Review is now visible on the product page.'
            : 'Review has been hidden from the product page.';

        return back()->with('status', $message);
    }
}
