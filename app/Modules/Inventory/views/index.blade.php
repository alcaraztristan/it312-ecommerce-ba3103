@extends('layouts.app')

@section('title', 'Inventory & stock')

@section('content')
<h1 class="text-2xl font-bold mb-6">Inventory &amp; stock</h1>
@include('dashboard::partials.admin-menu')

<div class="overflow-x-auto rounded bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="border-b bg-gray-50"><tr><th class="p-3">Product</th><th class="p-3">Stock</th><th class="p-3">History</th><th class="p-3">Restock</th><th class="p-3">Adjust stock</th></tr></thead>
        <tbody>
            @foreach ($products as $product)
                <tr class="border-b last:border-0">
                    <td class="p-3">{{ $product->name }}</td>
                    <td class="p-3">{{ $product->stock }}</td>
                    <td class="p-3">
                        <a href="{{ route('admin.inventory.history', $product) }}" class="text-blue-700 underline">View history<span class="sr-only"> for {{ $product->name }}</span></a>
                    </td>
                    <td class="p-3">
                        <form method="POST" action="{{ route('admin.inventory.restock', $product) }}" class="flex gap-2">
                            @csrf
                            <label class="sr-only" for="quantity-{{ $product->id }}">Quantity to add to {{ $product->name }}</label>
                            <input id="quantity-{{ $product->id }}" name="quantity" type="number" min="1" max="1000000" required class="w-24 rounded border px-2 py-1">
                            <button class="rounded bg-blue-700 px-3 py-1 text-white">Restock</button>
                        </form>
                    </td>
                    <td class="p-3">
                        <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="flex min-w-64 flex-col gap-2">
                            @csrf
                            <label class="sr-only" for="change-{{ $product->id }}">Stock change for {{ $product->name }} (positive or negative)</label>
                            <input id="change-{{ $product->id }}" name="change" type="number" min="-1000000" max="1000000" step="1" required placeholder="e.g. 5 or -2" class="w-36 rounded border px-2 py-1">
                            <label class="sr-only" for="explanation-{{ $product->id }}">Explanation for stock adjustment to {{ $product->name }}</label>
                            <textarea id="explanation-{{ $product->id }}" name="explanation" required maxlength="1000" rows="2" placeholder="Why is stock changing?" class="rounded border px-2 py-1"></textarea>
                            <button class="self-start rounded bg-amber-700 px-3 py-1 text-white">Adjust stock</button>
                        </form>
                        @error('change')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        @error('explanation')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
