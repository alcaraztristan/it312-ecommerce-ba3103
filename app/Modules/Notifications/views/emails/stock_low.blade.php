@extends('notifications::emails.layout')

@section('content')
    <h2 style="margin: 0 0 12px; font-size: 18px; color: #b91c1c;">Low Stock Alert</h2>
    <p style="margin: 0 0 16px;">
        A product in your catalog has reached or fallen below the low-stock threshold and needs restocking.
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse: collapse; margin: 12px 0 16px; border: 1px solid #e2e8f0; font-size: 14px;">
        <tbody>
            <tr>
                <td style="border-bottom: 1px solid #e2e8f0; color: #64748b; width: 40%;">Product</td>
                <td style="border-bottom: 1px solid #e2e8f0; font-weight: 700;">{{ $data['product_name'] ?? 'Product' }}</td>
            </tr>
            <tr>
                <td style="border-bottom: 1px solid #e2e8f0; color: #64748b;">Current Stock</td>
                <td style="border-bottom: 1px solid #e2e8f0; font-weight: 700; color: #b91c1c;">{{ $data['stock'] ?? 0 }}</td>
            </tr>
            @if (isset($data['threshold']))
                <tr>
                    <td style="color: #64748b;">Low Stock Threshold</td>
                    <td>{{ $data['threshold'] }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
