@extends('notifications::emails.layout')

@section('content')
    <h2 style="margin: 0 0 12px; font-size: 18px; color: #0f172a;">Payment Receipt</h2>
    <p style="margin: 0 0 16px;">
        We have confirmed your payment. Below is your official receipt and order summary.
    </p>

    @if (! empty($data['amount_paid']))
        <p style="margin: 0 0 8px;">
            <strong>Amount Paid:</strong> PHP {{ $data['amount_paid'] }}
        </p>
    @endif

    @if (! empty($data['payment_method']))
        <p style="margin: 0 0 8px;">
            <strong>Payment Method:</strong> {{ $data['payment_method'] }}
        </p>
    @endif

    @if (! empty($data['gateway_reference']))
        <p style="margin: 0 0 8px;">
            <strong>Reference:</strong> {{ $data['gateway_reference'] }}
        </p>
    @endif

    @if (! empty($data['paid_at']))
        <p style="margin: 0 0 16px;">
            <strong>Paid At:</strong> {{ $data['paid_at'] }}
        </p>
    @endif

    @include('notifications::emails.partials.order-summary', ['data' => $data])
@endsection
