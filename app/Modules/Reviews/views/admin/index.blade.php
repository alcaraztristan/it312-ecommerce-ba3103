@extends('layouts.app')

@section('title', 'Moderate reviews')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.dashboard') }}" class="text-sm underline">Back to admin dashboard</a>
    <h1 class="text-2xl font-bold mt-2">Moderate reviews</h1>
</div>

@if (session('status'))
    <div class="mb-4 rounded bg-green-100 text-green-800 px-4 py-3 text-sm">
        {{ session('status') }}
    </div>
@endif

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Customer reviews with visibility moderation controls</caption>
        <thead class="bg-gray-100">
            <tr>
                <th scope="col" class="px-4 py-3">Product</th>
                <th scope="col" class="px-4 py-3">User</th>
                <th scope="col" class="px-4 py-3">Rating</th>
                <th scope="col" class="px-4 py-3">Comment</th>
                <th scope="col" class="px-4 py-3">Status</th>
                <th scope="col" class="px-4 py-3">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reviews as $review)
                <tr class="border-t">
                    <td class="px-4 py-3 font-medium">
                        @if ($review->product)
                            <a href="{{ route('catalog.show', $review->product) }}" class="underline">
                                {{ $review->product->name }}
                            </a>
                        @else
                            <span class="text-gray-500">Deleted product</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $review->user?->name ?? 'Unknown user' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                        <span class="text-gray-500">({{ $review->rating }}/5)</span>
                    </td>
                    <td class="px-4 py-3 max-w-md">{{ $review->comment ?: '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-block rounded px-2 py-1 text-xs font-medium {{ $review->is_approved ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                            {{ $review->is_approved ? 'Visible' : 'Hidden' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    aria-label="{{ $review->is_approved ? 'Hide' : 'Show' }} review #{{ $review->id }}"
                                    class="underline {{ $review->is_approved ? 'text-red-700' : 'text-green-700' }}">
                                {{ $review->is_approved ? 'Hide' : 'Show' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-6 text-gray-500">No reviews yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $reviews->links() }}</div>
@endsection
