<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    /**
     * Display a paginated list of all reviews for admin moderation.
     */
    public function index(): View
    {
        $reviews = $this->reviews->getAllForAdmin();

        return view('reviews::admin.index', compact('reviews'));
    }

    /**
     * Toggle the approval visibility of a review.
     */
    public function toggle(Review $review): RedirectResponse
    {
        $updated = $this->reviews->toggleApproval($review);

        $message = $updated->is_approved
            ? 'Review is now visible on the product page.'
            : 'Review has been hidden from the product page.';

        return back()->with('status', $message);
    }
}
