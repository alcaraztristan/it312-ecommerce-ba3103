{{-- Included by Catalog team's product page: @includeIf('reviews::partials.product-reviews', ['product' => $product]) --}}
@php
    $reviews = \App\Modules\Reviews\Models\Review::with('user')
        ->where('product_id', $product->id)
        ->where('is_approved', true)
        ->latest()
        ->get();
    $average = app(\App\Contracts\ReviewServiceInterface::class)->getAverageRating($product->id);
    $hasPurchased = auth()->check()
        ? app(\App\Contracts\OrderServiceInterface::class)->hasPurchased(auth()->id(), $product->id)
        : false;
    $hasReviewed = auth()->check()
        ? \App\Modules\Reviews\Models\Review::where('product_id', $product->id)
            ->where('user_id', auth()->id())
            ->exists()
        : false;
    $canReview = $hasPurchased && ! $hasReviewed;
@endphp

<section class="bg-white rounded shadow p-6 mt-8">
    <h2 class="text-lg font-semibold mb-1">Reviews</h2>
    <p class="text-sm text-gray-600 mb-4">
        {{ $average ? $average.' / 5 from '.$reviews->count().' review(s)' : 'No reviews yet.' }}
    </p>

    @if (session('status'))
        <div class="mb-4 rounded bg-green-100 text-green-800 px-4 py-3 text-sm">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-800 px-4 py-3 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @auth
        @if ($canReview)
            <form method="POST" action="{{ route('reviews.store', $product) }}" class="mb-6 space-y-3 border-t pt-4">
                @csrf
                <div>
                    <label for="rating" class="block text-sm font-medium text-gray-700 mb-1">Rating</label>
                    <select id="rating" name="rating" required class="border rounded px-3 py-2 text-sm w-full sm:w-48">
                        <option value="">Select a rating</option>
                        @for ($stars = 5; $stars >= 1; $stars--)
                            <option value="{{ $stars }}" @selected((int) old('rating') === $stars)>
                                {{ $stars }} {{ $stars === 1 ? 'star' : 'stars' }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label for="comment" class="block text-sm font-medium text-gray-700 mb-1">Comment (optional)</label>
                    <textarea id="comment" name="comment" rows="3" maxlength="2000"
                              placeholder="Share your thoughts about this product..."
                              class="border rounded px-3 py-2 text-sm w-full">{{ old('comment') }}</textarea>
                </div>
                <button type="submit" class="bg-gray-900 text-white text-sm rounded px-4 py-2 hover:bg-gray-800">
                    Submit review
                </button>
            </form>
        @elseif ($hasReviewed)
            <p class="mb-6 border-t pt-4 text-sm text-gray-600">
                You have already reviewed this product.
            </p>
        @else
            <p class="mb-6 border-t pt-4 text-sm text-gray-600">
                Only verified buyers can write a review for this product.
            </p>
        @endif
    @else
        <p class="mb-6 border-t pt-4 text-sm text-gray-600">
            Please <a href="{{ route('login') }}" class="underline font-medium text-gray-900">log in</a> to write a review.
        </p>
    @endauth

    @foreach ($reviews as $review)
        <div class="border-t py-3">
            <p class="text-sm"><strong>{{ $review->user->name }}</strong> · {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
            <p class="text-sm text-gray-700">{{ $review->comment }}</p>
        </div>
    @endforeach
</section>
