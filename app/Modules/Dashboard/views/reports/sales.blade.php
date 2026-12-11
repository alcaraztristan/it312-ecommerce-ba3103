@extends('layouts.app')

@section('title', 'Sales report')

@section('content')
<h1 class="text-2xl font-bold mb-6">Sales report</h1>
@include('dashboard::partials.admin-menu')

<form method="GET" action="{{ route('admin.reports.sales') }}" class="mb-6 flex flex-wrap items-end gap-4 rounded bg-white p-4 shadow">
    <div>
        <label for="from" class="mb-1 block text-sm">From</label>
        <input id="from" name="from" type="date" value="{{ $dates['from'] ?? '' }}" class="rounded border px-3 py-2">
    </div>
    <div>
        <label for="to" class="mb-1 block text-sm">To</label>
        <input id="to" name="to" type="date" value="{{ $dates['to'] ?? '' }}" class="rounded border px-3 py-2">
    </div>
    <button class="rounded bg-blue-700 px-4 py-2 text-white">Apply dates</button>
    <a class="rounded border px-4 py-2" href="{{ route('admin.reports.sales') }}">Clear</a>
    <a class="rounded border px-4 py-2" href="{{ route('admin.reports.export', $dates) }}">Download CSV</a>
</form>

<div class="grid gap-4 md:grid-cols-3 mb-6">
    <div class="rounded bg-white p-4 shadow"><p class="text-sm text-gray-500">Total sales</p><p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p></div>
    <div class="rounded bg-white p-4 shadow"><p class="text-sm text-gray-500">Orders</p><p class="text-2xl font-bold">{{ $summary['order_count'] }}</p></div>
    <div class="rounded bg-white p-4 shadow"><p class="text-sm text-gray-500">Average order value</p><p class="text-2xl font-bold">₱{{ number_format($summary['average_order_value'], 2) }}</p></div>
</div>

<div class="grid gap-6 md:grid-cols-2">
    <section class="rounded bg-white p-4 shadow">
        <h2 class="mb-2 font-semibold">Orders by status</h2>
        @forelse ($summary['orders_by_status'] as $status => $count)
            <p class="text-sm"><span class="capitalize">{{ $status }}</span>: {{ $count }}</p>
        @empty
            <p class="text-sm text-gray-500">No orders in this date range.</p>
        @endforelse
    </section>
    <section class="rounded bg-white p-4 shadow">
        <h2 class="mb-2 font-semibold">Top products</h2>
        @forelse ($summary['top_products'] as $product)
            <p class="text-sm">{{ $product->name }} — {{ $product->quantity_sold }} sold</p>
        @empty
            <p class="text-sm text-gray-500">No sales in this date range.</p>
        @endforelse
    </section>
</div>
@endsection
