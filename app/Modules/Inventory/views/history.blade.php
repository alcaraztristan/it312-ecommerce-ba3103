@extends('layouts.app')

@section('title', 'Stock history')

@section('content')
<p class="mb-4"><a href="{{ route('admin.inventory.index') }}" class="text-blue-700 underline">Back to inventory</a></p>
<h1 class="text-2xl font-bold mb-2">Stock history</h1>
<p class="mb-1 font-semibold">{{ $product->name }}</p>
<p class="mb-6 text-sm text-gray-600">Current stock: {{ $product->stock }} · Newest first · Dates in {{ config('app.timezone') }}</p>

<div class="overflow-x-auto rounded bg-white shadow">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Stock movements for {{ $product->name }}, newest first</caption>
        <thead class="border-b bg-gray-50">
            <tr>
                <th scope="col" class="p-3">Date and time</th>
                <th scope="col" class="p-3">Quantity change</th>
                <th scope="col" class="p-3">Reason</th>
                <th scope="col" class="p-3">Notes</th>
                <th scope="col" class="p-3">User</th>
                <th scope="col" class="p-3">Order</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr class="border-b last:border-0 align-top">
                    <td class="p-3 whitespace-nowrap">
                        @if ($movement->created_at)
                            <time datetime="{{ $movement->created_at->toIso8601String() }}">{{ $movement->created_at->format('Y-m-d H:i:s') }}</time>
                        @else
                            —
                        @endif
                    </td>
                    <td class="p-3 font-semibold tabular-nums">{{ $movement->change > 0 ? '+' : '' }}{{ $movement->change }}</td>
                    <td class="p-3">{{ ucfirst($movement->reason) }}</td>
                    <td class="p-3 whitespace-pre-wrap">{{ $movement->notes ?? '—' }}</td>
                    <td class="p-3">
                        @if ($movement->user)
                            {{ $movement->user->name }}
                            <span class="block text-xs text-gray-500">{{ $movement->user->email }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="p-3">
                        @if ($movement->order)
                            {{ $movement->order->number() }}
                            <span class="block text-xs text-gray-500">{{ ucfirst($movement->order->status) }}</span>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-6 text-center text-gray-500">No stock movements recorded for this product.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $movements->links() }}</div>
@endsection
