@extends('layouts.app')

@section('title', 'Wishlist')

@section('content')
<h1 class="text-2xl font-bold mb-6">Your wishlist</h1>

<div class="flex flex-wrap gap-4 mb-6">
    <a href="{{ route('catalog.index') }}" class="underline">
        Continue shopping
    </a>
    <a href="{{ route('cart.index') }}" class="underline">
        View cart
    </a>
</div>

@if ($items->isEmpty())
    <div class="bg-white rounded shadow p-6">
        <p>Your wishlist is empty. Save a product from its product page.</p>
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($items as $item)
            <article class="bg-white rounded shadow p-4">
                <img
                    src="{{ $item->product->imageUrl() }}"
                    alt="{{ $item->product->name }}"
                    class="w-full h-40 object-cover rounded mb-3"
                >

                <h2 class="font-bold mb-2">
                    {{ $item->product->name }}
                </h2>

                <p class="mb-3">
                    ₱{{ number_format($item->product->price, 2) }}
                </p>

                @if ($item->product->is_active)
                    <a href="{{ route('catalog.show', $item->product) }}"
                       class="underline">
                        View product
                    </a>
                @else
                    <p class="text-gray-500">
                        This product is currently unavailable.
                    </p>
                @endif

                <form method="POST"
                      action="{{ route('wishlist.toggle', $item->product) }}"
                      class="mt-4"
                      onsubmit="return confirm('Are you sure you want to remove this product from your wishlist?');">
                    @csrf

                    <button type="submit"
                            aria-label="Remove {{ $item->product->name }} from wishlist"
                            class="bg-red-600 text-white rounded px-4 py-2">
                        Remove from wishlist
                    </button>
                </form>
            </article>
        @endforeach
    </div>
@endif
@endsection