@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<h1 class="text-2xl font-bold mb-6">Admin dashboard</h1>
@include('dashboard::partials.admin-menu')

<p class="mb-6"><a class="text-blue-700 underline" href="{{ route('admin.reports.sales') }}">View sales report</a></p>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Total sales</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p>
    </div>
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Orders</p>
        <p class="text-2xl font-bold">{{ $summary['order_count'] }}</p>
    </div>
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Average order value</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['average_order_value'], 2) }}</p>
    </div>
</div>

@include('dashboard::partials.daily-sales-chart')

<section class="bg-white rounded shadow p-4 mb-6">
    <h2 class="font-semibold mb-2">Orders by status</h2>
    <div class="flex flex-wrap gap-4">
        @forelse ($summary['orders_by_status'] as $status => $count)
            <p class="text-sm"><span class="capitalize">{{ $status }}</span>: {{ $count }}</p>
        @empty
            <p class="text-sm text-gray-500">No orders yet.</p>
        @endforelse
    </div>
</section>

<div class="grid md:grid-cols-2 gap-6">
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Low stock</h2>
        @forelse ($lowStock as $product)
            <p class="text-sm">{{ $product->name }} — {{ $product->stock }} left</p>
        @empty
            <p class="text-sm text-gray-500">No low-stock products.</p>
        @endforelse
    </section>
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Top products</h2>
        @forelse ($summary['top_products'] as $product)
            <p class="text-sm">{{ $product->name }} — {{ $product->quantity_sold }} sold</p>
        @empty
            <p class="text-sm text-gray-500">No sales yet.</p>
        @endforelse
    </section>
</div>

@endsection
