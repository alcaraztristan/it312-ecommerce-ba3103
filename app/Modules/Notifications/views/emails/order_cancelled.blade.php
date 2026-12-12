@extends('notifications::emails.layout')

@section('content')
    <h2 style="margin: 0 0 12px; font-size: 18px; color: #0f172a;">Order Cancelled</h2>
    <p style="margin: 0 0 16px;">
        Your order has been cancelled. Here are the details of the cancelled order for your records.
    </p>

    @include('notifications::emails.partials.order-summary', ['data' => $data])
@endsection
