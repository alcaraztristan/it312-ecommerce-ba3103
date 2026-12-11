@extends('layouts.app')

@section('title', 'Payment status')

@section('content')
@php
    if ($payment->status === 'paid') {
        $title = 'Payment successful';
        $message = 'Your payment has been confirmed.';
        $color = 'bg-green-100 text-green-800';
    } elseif ($payment->status === 'failed') {
        $title = 'Payment unsuccessful';
        $message = 'The gateway reported that your payment failed.';
        $color = 'bg-red-100 text-red-800';
    } else {
        $title = 'Waiting for payment confirmation';
        $message = 'Your payment is still pending. Refresh this page shortly.';
        $color = 'bg-yellow-100 text-yellow-800';
    }
@endphp

<div class="max-w-2xl mx-auto">
    <div class="bg-white border rounded-xl shadow-sm overflow-hidden">

        <div class="p-6 {{ $color }}" role="status">
            <h1 class="text-2xl font-bold">{{ $title }}</h1>
            <p class="mt-2">{{ $message }}</p>
        </div>

        <div class="p-6">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <dt class="text-sm text-gray-500">Order number</dt>
                    <dd class="font-semibold">{{ $order->number() }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">Payment amount</dt>
                    <dd class="font-semibold">
                        ₱{{ number_format((float) $payment->amount, 2) }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">Payment status</dt>
                    <dd class="font-semibold">
                        {{ ucfirst($payment->status) }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">Order status</dt>
                    <dd class="font-semibold">
                        {{ ucfirst($order->status) }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-sm text-gray-500">Payment reference</dt>
                    <dd class="font-mono break-all">
                        {{ $payment->gateway_reference }}
                    </dd>
                </div>
            </dl>

            <div class="flex flex-wrap gap-3 mt-6">
                <a href="{{ route('orders.index') }}"
                   class="bg-gray-900 text-white px-4 py-2 rounded-lg">
                    My Orders
                </a>

                @if ($payment->status === 'pending')
                    <a href="{{ route(request()->route()->getName(), ['checkout_id' => $payment->gateway_reference]) }}"
                       class="border px-4 py-2 rounded-lg">
                        Refresh status
                    </a>
                @endif

                <a href="{{ route('catalog.index') }}"
                   class="border px-4 py-2 rounded-lg">
                    Continue shopping
                </a>
            </div>
        </div>
    </div>
</div>
@endsection