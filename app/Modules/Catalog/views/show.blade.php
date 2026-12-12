@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="grid md:grid-cols-2 gap-8 bg-white rounded shadow p-6">
    <div>
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full rounded">

        @if ($product->images->isNotEmpty())
            <section class="mt-4" aria-labelledby="product-gallery-heading">
                <h2 id="product-gallery-heading" class="font-semibold mb-2">More product images</h2>
                <p class="text-sm text-gray-600 mb-3">Select an image to view it at full size.</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach ($product->images as $galleryImage)
                        <a href="{{ $galleryImage->imageUrl() }}"
                           class="block rounded border focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2">
                            <img src="{{ $galleryImage->imageUrl() }}"
                                 alt="{{ $product->name }} — gallery image {{ $loop->iteration }}"
                                 loading="lazy" class="w-full h-36 object-contain rounded">
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <div>
        <p class="text-sm text-gray-500">{{ $product->category->name }}</p>
        <h1 class="text-2xl font-bold">{{ $product->name }}</h1>
        <p class="text-2xl font-bold my-3">₱{{ number_format($product->price, 2) }}</p>
        <p class="text-sm mb-4">{{ $product->stock > 0 ? $product->stock.' in stock' : 'Out of stock' }}</p>
        <p class="mb-6 whitespace-pre-line">{{ $product->description }}</p>

        {{-- Integration point: Cart team owns the cart.add route --}}
        @auth
            <form method="POST" action="{{ route('cart.add', $product) }}" class="flex gap-2">
                @csrf
                <input type="number" name="quantity" value="1" min="1" class="w-20 border rounded px-2 py-2">
                <button class="bg-gray-900 text-white rounded px-4 py-2" @disabled($product->stock < 1)>Add to cart</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="underline">Log in to buy</a>
        @endauth
        @includeIf('cart::partials.wishlist-button', ['product' => $product])
    </div>
</div>

{{-- Integration point: Reviews team provides this partial. It shows nothing until they create it. --}}
@includeIf('reviews::partials.product-reviews', ['product' => $product])
@if ($relatedProducts->isNotEmpty())
    <section class="mt-8" aria-labelledby="related-products-heading">
        <h2 id="related-products-heading" class="text-xl font-bold mb-4">Related products</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($relatedProducts as $relatedProduct)
                <a href="{{ route('catalog.show', $relatedProduct) }}"
                   class="bg-white rounded shadow hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 block overflow-hidden">
                    <img src="{{ $relatedProduct->imageUrl() }}" alt="{{ $relatedProduct->name }}"
                         loading="lazy" class="w-full h-40 object-cover">
                    <div class="p-3">
                        <p class="text-xs text-gray-500">{{ $relatedProduct->category->name }}</p>
                        <h3 class="font-medium">{{ $relatedProduct->name }}</h3>
                        <p class="font-bold">₱{{ number_format($relatedProduct->price, 2) }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
@endsection
