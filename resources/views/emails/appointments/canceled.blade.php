<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #c0392b; color: white; padding: 24px; border-radius: 8px 8px 0 0; }
        .body { background: #f9f9f9; padding: 24px; border-radius: 0 0 8px 8px; }
        .detail { margin: 8px 0; }
        .label { font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px; }
        .value { font-size: 16px; font-weight: bold; margin-top: 2px; }
        .footer { margin-top: 24px; font-size: 12px; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <h2 style="margin:0">Appointment Canceled</h2>
    </div>
    <div class="body">
        <p>Hi {{ $appointment->name }}, your appointment has been canceled.</p>

        <div class="detail">
            <div class="label">Service</div>
            <div class="value">{{ $appointment->service->title }}</div>
        </div>

        <div class="detail">
            <div class="label">Was scheduled for</div>
            <div class="value">{{ $appointment->starts_at->format('l, F j, Y \a\t g:i A') }}</div>
        </div>

        <p style="margin-top: 24px; color: #555;">
            If you did not cancel this appointment or believe this is a mistake, please contact us.
        </p>

        <p style="color: #555;">
            You can book a new appointment at any time on our website.
        </p>

        <div class="footer">
            You received this email because an appointment was canceled with this email address.
        </div>
    </div>
</body>
</html>
