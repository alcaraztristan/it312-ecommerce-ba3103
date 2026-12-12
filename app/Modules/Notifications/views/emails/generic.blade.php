@extends('notifications::emails.layout')

@section('content')
    <h2 style="margin: 0 0 12px; font-size: 18px; color: #0f172a;">Notification Update</h2>
    <p style="margin: 0 0 16px;">
        You have a new update regarding your account or order.
    </p>

    @include('notifications::emails.partials.order-summary', ['data' => $data])
@endsection
