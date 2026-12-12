@extends('notifications::emails.layout')

@section('content')
    <h2 style="margin: 0 0 12px; font-size: 18px; color: #0f172a;">Order Shipped</h2>
    <p style="margin: 0 0 16px;">
        Good news! Your order is on its way. Below are your shipment tracking details and order summary.
    </p>

    @if (! empty($data['courier']))
        <p style="margin: 0 0 8px;">
            <strong>Courier:</strong> {{ $data['courier'] }}
        </p>
    @endif

    @if (! empty($data['tracking_number']))
        <p style="margin: 0 0 8px;">
            <strong>Tracking Number:</strong> {{ $data['tracking_number'] }}
        </p>
    @endif

    @if (! empty($data['shipped_at']))
        <p style="margin: 0 0 8px;">
            <strong>Shipped At:</strong> {{ $data['shipped_at'] }}
        </p>
    @endif

    @if (! empty($data['shipping_address']))
        <p style="margin: 0 0 16px;">
            <strong>Shipping Address:</strong> {{ $data['shipping_address'] }}
        </p>
    @endif

    @include('notifications::emails.partials.order-summary', ['data' => $data])
@endsection
