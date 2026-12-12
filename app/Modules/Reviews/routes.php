<?php

use App\Modules\Reviews\Http\Controllers\AdminReviewController;
use App\Modules\Reviews\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Reviews team - Reviews & Ratings

Route::middleware('auth')->post('/products/{product}/reviews', [ReviewController::class, 'store'])->name('reviews.store');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/toggle', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');
});
