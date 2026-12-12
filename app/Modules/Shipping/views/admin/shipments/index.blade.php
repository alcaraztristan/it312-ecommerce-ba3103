@extends('layouts.app')

@section('title', 'Admin · Shipments')

@section('content')
@php
    $statuses = ['preparing', 'shipped', 'delivered'];
@endphp

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-500 hover:text-gray-900 hover:underline">&larr; Back to dashboard</a>
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mt-1">Manage shipments</h1>
        <p class="text-sm text-gray-500 mt-0.5">Assign a courier and tracking number, then mark orders as shipped.</p>
    </div>
</div>

{{-- Status summary & filter --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
    <a href="{{ route('admin.shipments.index') }}" class="rounded-xl border p-3.5 bg-white transition {{ $activeStatus === null ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-200 hover:border-gray-300' }}">
        <p class="text-xs text-gray-500">All shipments</p>
        <p class="text-xl font-bold text-gray-900 mt-1">{{ $totalShipmentsCount }}</p>
    </a>
    @foreach ($statuses as $status)
        <a href="{{ route('admin.shipments.index', ['status' => $status]) }}" class="rounded-xl border p-3.5 bg-white transition {{ $activeStatus === $status ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-200 hover:border-gray-300' }}">
            <p class="text-xs text-gray-500 capitalize">{{ $status }}</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ (int) ($statusCounts[$status] ?? 0) }}</p>
        </a>
    @endforeach
</div>

@if ($shipments->isEmpty())
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-10 text-center">
        <h2 class="text-base font-semibold text-gray-900">
            {{ $activeStatus ? "No {$activeStatus} shipments found" : 'No shipments yet' }}
        </h2>
        <p class="text-sm text-gray-500 mt-1">
            {{ $activeStatus ? 'Try clearing the status filter to see all shipments.' : 'Shipments appear here once customer orders are placed.' }}
        </p>
        @if ($activeStatus)
            <a href="{{ route('admin.shipments.index') }}" class="inline-flex items-center mt-4 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                Show all shipments
            </a>
        @endif
    </div>
@else
    {{-- Mobile cards --}}
    <div class="space-y-3 lg:hidden">
        @foreach ($shipments as $shipment)
            @php
                $order = $shipment->order;
                $badgeStyle = match ($shipment->status) {
                    'preparing' => 'bg-amber-50 text-amber-800 ring-amber-200',
                    'shipped' => 'bg-indigo-50 text-indigo-800 ring-indigo-200',
                    'delivered' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                    default => 'bg-gray-100 text-gray-700 ring-gray-200',
                };
            @endphp
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-gray-900">
                            @if ($order)
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-blue-600 hover:underline">{{ $order->number() }}</a>
                            @else
                                Order #{{ $shipment->order_id }}
                            @endif
                        </p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $order?->user?->name ?? 'Unknown customer' }}</p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ring-1 ring-inset {{ $badgeStyle }}">
                        {{ $shipment->status }}
                    </span>
                </div>

                <div class="text-xs text-gray-600 space-y-1 border-t border-gray-100 pt-2.5">
                    <p>Courier: <span class="font-medium text-gray-900">{{ $shipment->courier ?? '—' }}</span></p>
                    <p>Tracking #: <span class="font-mono font-medium text-gray-900">{{ $shipment->tracking_number ?? '—' }}</span></p>
                    @if ($shipment->shipped_at)
                        <p>Shipped at: <span class="text-gray-900">{{ $shipment->shipped_at->format('M d, Y g:i A') }}</span></p>
                    @endif
                </div>

                @if ($shipment->status === 'preparing' && $order?->status !== \App\Modules\Orders\Models\Order::CANCELLED)
                    <form method="POST" action="{{ route('admin.shipments.ship', $shipment) }}" class="space-y-2 pt-2 border-t border-gray-100">
                        @csrf
                        <input
                            type="text"
                            name="courier"
                            value="{{ old('courier') }}"
                            placeholder="Courier (e.g. J&T Express)"
                            required
                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-gray-900 focus:outline-none"
                        >
                        <input
                            type="text"
                            name="tracking_number"
                            value="{{ old('tracking_number') }}"
                            placeholder="Tracking number"
                            required
                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-mono focus:border-gray-900 focus:outline-none"
                        >
                        <button type="submit" class="w-full rounded-lg bg-gray-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-gray-800 transition cursor-pointer">
                            Mark shipped
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Desktop table --}}
    <div class="hidden lg:block bg-white border border-gray-200 rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left border-b border-gray-200 bg-gray-50/70 text-xs uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="px-4 py-3.5 font-medium">Order</th>
                    <th class="px-4 py-3.5 font-medium">Customer</th>
                    <th class="px-4 py-3.5 font-medium">Courier</th>
                    <th class="px-4 py-3.5 font-medium">Tracking #</th>
                    <th class="px-4 py-3.5 font-medium">Status</th>
                    <th class="px-4 py-3.5 font-medium">Shipped At</th>
                    <th class="px-4 py-3.5 font-medium">Dispatch</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($shipments as $shipment)
                    @php
                        $order = $shipment->order;
                        $badgeStyle = match ($shipment->status) {
                            'preparing' => 'bg-amber-50 text-amber-800 ring-amber-200',
                            'shipped' => 'bg-indigo-50 text-indigo-800 ring-indigo-200',
                            'delivered' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                            default => 'bg-gray-100 text-gray-700 ring-gray-200',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50/60 transition align-top">
                        <td class="px-4 py-3.5 font-semibold whitespace-nowrap">
                            @if ($order)
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-blue-600 hover:underline">{{ $order->number() }}</a>
                                <p class="text-xs font-normal text-gray-400 capitalize">Order: {{ $order->status }}</p>
                            @else
                                <span>Order #{{ $shipment->order_id }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-medium text-gray-900">{{ $order?->user?->name ?? 'Unknown' }}</div>
                            <div class="text-xs text-gray-500">{{ $order?->user?->email }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-gray-700 whitespace-nowrap">{{ $shipment->courier ?? '—' }}</td>
                        <td class="px-4 py-3.5 font-mono text-xs text-gray-700 whitespace-nowrap">{{ $shipment->tracking_number ?? '—' }}</td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ring-1 ring-inset {{ $badgeStyle }}">
                                {{ $shipment->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-gray-600 whitespace-nowrap">
                            {{ $shipment->shipped_at ? $shipment->shipped_at->format('M d, Y g:i A') : '—' }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if ($shipment->status === 'preparing' && $order?->status !== \App\Modules\Orders\Models\Order::CANCELLED)
                                <form method="POST" action="{{ route('admin.shipments.ship', $shipment) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input
                                        type="text"
                                        name="courier"
                                        placeholder="Courier"
                                        required
                                        class="w-32 rounded-lg border border-gray-300 px-2.5 py-1 text-xs focus:border-gray-900 focus:outline-none"
                                    >
                                    <input
                                        type="text"
                                        name="tracking_number"
                                        placeholder="Tracking #"
                                        required
                                        class="w-36 rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-mono focus:border-gray-900 focus:outline-none"
                                    >
                                    <button type="submit" class="rounded-lg bg-gray-900 px-3 py-1 text-xs font-medium text-white hover:bg-gray-800 transition cursor-pointer">
                                        Mark shipped
                                    </button>
                                </form>
                            @elseif ($order?->status === \App\Modules\Orders\Models\Order::CANCELLED)
                                <span class="text-xs text-rose-600">Order cancelled</span>
                            @else
                                <span class="text-xs text-gray-400">Dispatched</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $shipments->links() }}</div>
@endif
@endsection
