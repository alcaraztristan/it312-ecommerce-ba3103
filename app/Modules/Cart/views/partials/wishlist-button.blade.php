<div class="mt-4 flex flex-wrap items-center gap-3">
    @auth
        <form method="POST"
              action="{{ route('wishlist.toggle', $product) }}"
              @if ($isWishlisted)
                  onsubmit="return confirm('Are you sure you want to remove this product from your wishlist?');"
              @endif
        >
            @csrf

            <button type="submit"
                    class="{{ $isWishlisted ? 'bg-red-600 text-white' : 'border' }} rounded px-4 py-2">
                {{ $isWishlisted ? 'Remove from wishlist' : 'Save to wishlist' }}
            </button>
        </form>

        <a href="{{ route('wishlist.index') }}" class="underline">
            View wishlist
        </a>
    @else
        <a href="{{ route('login') }}" class="underline">
            Log in to save to your wishlist
        </a>
    @endauth
</div>