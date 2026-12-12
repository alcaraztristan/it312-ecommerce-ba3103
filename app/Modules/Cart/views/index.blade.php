@extends('layouts.app')

@section('title', 'Cart')

@section('content')
<h1 class="text-2xl font-bold mb-6">Your cart</h1>

@if ($items->isEmpty())
    <p>Your cart is empty. <a href="{{ route('catalog.index') }}" class="underline">Continue shopping</a></p>
@else
    <div class="overflow-x-auto">
    <table class="w-full bg-white rounded shadow text-sm">
        <thead class="text-left border-b">
            <tr><th class="p-3">Product</th><th class="p-3">Price</th><th class="p-3">Qty</th><th class="p-3 text-right">Total</th><th></th></tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr class="border-b">
                    <td class="p-3">{{ $item->product->name }}</td>
                    <td class="p-3">₱{{ number_format($item->product->price, 2) }}</td>
                    <td class="p-3">
                        <form method="POST"
                            action="{{ route('cart.update', $item) }}"
                            class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')

                            <input type="hidden" name="item_id" value="{{ $item->id }}">

                            <label for="quantity-{{ $item->id }}" class="sr-only">
                                Quantity for {{ $item->product->name }}
                            </label>

                            <input
                                id="quantity-{{ $item->id }}"
                                type="number"
                                name="quantity"
                                min="1"
                                value="{{ (int) old('item_id') === (int) $item->id ? old('quantity', $item->quantity) : $item->quantity }}"
                                class="w-20 border rounded px-2 py-2"
                                required
                            >

                            <button type="submit"
                                    class="bg-gray-900 text-white rounded px-4 py-2">
                                Update
                            </button>
                         </form>
                    </td>

                    <td class="p-3 text-right">
                        ₱{{ number_format($item->lineTotal(), 2) }}
                    </td>

                   <td class="p-3">
    <form method="POST"
          action="{{ route('cart.remove', $item) }}"
          onsubmit="return confirm('Are you sure you want to remove this item?');">
        @csrf
        @method('DELETE')

        <button type="submit"
                aria-label="Remove {{ $item->product->name }} from cart"
                class="bg-red-600 text-white rounded px-4 py-2">
            Remove
        </button>
    </form>
</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    <div class="mt-6 flex flex-wrap justify-end items-center gap-6">
        <p class="text-lg">Subtotal: <strong>₱{{ number_format($subtotal, 2) }}</strong></p>
        {{-- Integration point: Orders team owns the checkout.show route --}}
        <a href="{{ route('checkout.show') }}" class="bg-gray-900 text-white rounded px-4 py-2">Checkout</a>
    </div>
@endif
@endsection
