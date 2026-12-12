<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $emailSubject ?? config('app.name') }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f8fafc; font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.5;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 640px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px; background-color: #0f172a; color: #ffffff;">
                <h1 style="margin: 0; font-size: 20px; font-weight: 700;">{{ config('app.name') }}</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px;">
                <p style="margin-top: 0;">Hi {{ $recipientName ?: 'Customer' }},</p>

                @yield('content')

                <p style="margin-bottom: 0; margin-top: 24px; color: #64748b; font-size: 13px;">
                    Thank you for shopping with {{ config('app.name') }}.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
