@extends('notifications::emails.layout')

@section('content')
    <h2 style="margin: 0 0 12px; font-size: 18px; color: #0f172a;">Order Confirmation</h2>
    <p style="margin: 0 0 16px;">
        Thank you for your order! We have received your order and are preparing it for processing.
    </p>

    @if (! empty($data['payment_method']))
        <p style="margin: 0 0 8px;">
            <strong>Payment Method:</strong> {{ $data['payment_method'] }}
        </p>
    @endif

    @if (! empty($data['shipping_address']))
        <p style="margin: 0 0 16px;">
            <strong>Shipping Address:</strong> {{ $data['shipping_address'] }}
        </p>
    @endif

    @include('notifications::emails.partials.order-summary', ['data' => $data])
@endsection
