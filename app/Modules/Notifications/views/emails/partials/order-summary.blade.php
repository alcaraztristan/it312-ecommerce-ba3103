@if (! empty($data['order_number']))
    <p style="margin: 16px 0 8px;">
        <strong>Order Number:</strong> {{ $data['order_number'] }}
    </p>
@endif

@if (! empty($data['items']) && is_array($data['items']))
    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse: collapse; margin: 12px 0 16px; border: 1px solid #e2e8f0; font-size: 14px;">
        <thead>
            <tr style="background-color: #f1f5f9; text-align: left;">
                <th style="border-bottom: 1px solid #e2e8f0;">Item</th>
                <th style="border-bottom: 1px solid #e2e8f0; text-align: center;">Qty</th>
                <th style="border-bottom: 1px solid #e2e8f0; text-align: right;">Price</th>
                <th style="border-bottom: 1px solid #e2e8f0; text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['items'] as $item)
                <tr>
                    <td style="border-bottom: 1px solid #e2e8f0;">{{ $item['name'] ?? 'Item' }}</td>
                    <td style="border-bottom: 1px solid #e2e8f0; text-align: center;">{{ $item['quantity'] ?? 1 }}</td>
                    <td style="border-bottom: 1px solid #e2e8f0; text-align: right;">PHP {{ $item['unit_price'] ?? '0.00' }}</td>
                    <td style="border-bottom: 1px solid #e2e8f0; text-align: right;">PHP {{ $item['line_total'] ?? '0.00' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table role="presentation" width="100%" cellspacing="0" cellpadding="4" style="font-size: 14px; margin-top: 8px;">
    @if (isset($data['subtotal']))
        <tr>
            <td style="color: #64748b;">Subtotal</td>
            <td style="text-align: right;">PHP {{ $data['subtotal'] }}</td>
        </tr>
    @endif
    @if (isset($data['discount']) && (float) str_replace(',', '', (string) $data['discount']) > 0)
        <tr>
            <td style="color: #64748b;">Discount</td>
            <td style="text-align: right;">- PHP {{ $data['discount'] }}</td>
        </tr>
    @endif
    @if (isset($data['shipping_fee']))
        <tr>
            <td style="color: #64748b;">Shipping Fee</td>
            <td style="text-align: right;">PHP {{ $data['shipping_fee'] }}</td>
        </tr>
    @endif
    @if (isset($data['total']))
        <tr>
            <td style="font-weight: 700; border-top: 1px solid #e2e8f0; padding-top: 8px;">Order Total</td>
            <td style="font-weight: 700; text-align: right; border-top: 1px solid #e2e8f0; padding-top: 8px;">PHP {{ $data['total'] }}</td>
        </tr>
    @endif
</table>
