@extends('layouts.app')

@section('title', 'Tracking · ' . $order->number())

@section('content')
@php
    $steps = [
        'preparing' => 'Preparing shipment',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
    ];
    $stepKeys = array_keys($steps);
    $currentStepIndex = $shipment ? array_search($shipment->status, $stepKeys, true) : false;

    $shipmentStatusStyle = match ($shipment?->status) {
        'preparing' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'shipped' => 'bg-indigo-50 text-indigo-800 ring-indigo-200',
        'delivered' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        default => 'bg-gray-100 text-gray-700 ring-gray-200',
    };
@endphp

<div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('orders.show', $order) }}" class="text-sm text-gray-500 hover:text-gray-900 hover:underline">&larr; Back to order {{ $order->number() }}</a>
            <div class="flex flex-wrap items-center gap-3 mt-1.5">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Shipment tracking</h1>
                @if ($shipment)
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium capitalize ring-1 ring-inset {{ $shipmentStatusStyle }}">
                        {{ $shipment->status }}
                    </span>
                @endif
            </div>
            <p class="text-sm text-gray-500 mt-1">
                Order <span class="font-semibold text-gray-800">{{ $order->number() }}</span>
                &middot; Placed on {{ $order->created_at->format('M d, Y g:i A') }}
            </p>
        </div>
    </div>
</div>

@if (! $shipment)
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-8 text-center">
        <h2 class="text-base font-semibold text-gray-900">No tracking information yet</h2>
        <p class="text-sm text-gray-500 mt-1">Your shipment record will appear here once your order is being prepared for dispatch.</p>
        <a href="{{ route('orders.show', $order) }}" class="inline-flex items-center mt-4 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800 transition">
            Return to order details
        </a>
    </div>
@else
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 sm:p-5 mb-6">
        <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-4">Delivery progress</h2>
        <ol class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @foreach ($steps as $key => $label)
                @php
                    $index = $loop->index;
                    $isDone = $currentStepIndex !== false && $index < $currentStepIndex;
                    $isCurrent = $currentStepIndex !== false && $index === $currentStepIndex;
                @endphp
                <li class="flex items-center gap-2.5 rounded-lg border p-3 {{ $isCurrent ? 'border-gray-900 bg-gray-50' : ($isDone ? 'border-emerald-200 bg-emerald-50/50' : 'border-gray-200 bg-white') }}">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-500') }}">
                        @if ($isDone)
                            &#10003;
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold truncate {{ $isDone ? 'text-emerald-800' : ($isCurrent ? 'text-gray-900' : 'text-gray-500') }}">{{ $label }}</p>
                        <p class="text-[11px] {{ $isCurrent ? 'text-gray-600' : 'text-gray-400' }}">
                            {{ $isDone ? 'Done' : ($isCurrent ? 'Current' : 'Upcoming') }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="grid md:grid-cols-2 gap-6">
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-gray-100 bg-gray-50/60">
                <h2 class="font-semibold text-gray-900">Tracking details</h2>
            </div>
            <dl class="p-4 sm:p-5 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">Status</dt>
                    <dd class="font-medium text-gray-900 capitalize">{{ $shipment->status }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">Courier</dt>
                    <dd class="font-medium text-gray-900">{{ $shipment->courier ?? 'Pending assignment' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">Tracking number</dt>
                    <dd class="font-mono font-semibold text-gray-900">{{ $shipment->tracking_number ?? 'Not assigned yet' }}</dd>
                </div>
            </dl>
        </section>

        <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-gray-100 bg-gray-50/60">
                <h2 class="font-semibold text-gray-900">Timeline &amp; destination</h2>
            </div>
            <dl class="p-4 sm:p-5 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">Prepared at</dt>
                    <dd class="text-gray-900">{{ $shipment->created_at?->format('M d, Y g:i A') ?? '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">Shipped at</dt>
                    <dd class="text-gray-900">{{ $shipment->shipped_at ? $shipment->shipped_at->format('M d, Y g:i A') : 'Not yet shipped' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">Delivered at</dt>
                    <dd class="text-gray-900">{{ $shipment->delivered_at ? $shipment->delivered_at->format('M d, Y g:i A') : 'Pending delivery' }}</dd>
                </div>
                <div class="pt-3 border-t border-gray-100">
                    <dt class="text-xs font-medium uppercase tracking-wider text-gray-500 mb-1">Delivery address</dt>
                    <dd class="text-gray-800">{{ $order->shipping_address ?: 'No shipping address provided.' }}</dd>
                </div>
            </dl>
        </section>
    </div>
@endif
@endsection
