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

<section class="mb-6 rounded bg-white p-4 shadow" aria-labelledby="previous-period-heading">
    <h2 id="previous-period-heading" class="mb-2 font-semibold">Average order value compared with the previous period</h2>
    @if ($previousPeriod === null)
        <p class="text-sm text-gray-500">Select both dates to compare with the previous period.</p>
    @else
        <p class="text-sm text-gray-500">Previous period: {{ $previousPeriod['from'] }} to {{ $previousPeriod['to'] }}</p>
        @if ($previousPeriod['average_order_value'] === null)
            <p class="mt-1 text-sm">No orders in the previous period.</p>
        @else
            <p class="mt-1 text-sm">Previous average order value: <strong>₱{{ number_format($previousPeriod['average_order_value'], 2) }}</strong></p>
            @if ($summary['order_count'] === 0)
                <p class="text-sm">No orders in the selected period.</p>
            @else
                @php($difference = round($summary['average_order_value'] - $previousPeriod['average_order_value'], 2))
                @if ($difference == 0)
                    <p class="text-sm">Same average order value as the previous period.</p>
                @else
                    <p class="text-sm">₱{{ number_format(abs($difference), 2) }} {{ $difference > 0 ? 'higher' : 'lower' }} than the previous period.</p>
                @endif
            @endif
        @endif
    @endif
</section>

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
