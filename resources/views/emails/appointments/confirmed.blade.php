<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #1a1a2e; color: white; padding: 24px; border-radius: 8px 8px 0 0; }
        .body { background: #f9f9f9; padding: 24px; border-radius: 0 0 8px 8px; }
        .detail { margin: 8px 0; }
        .label { font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px; }
        .value { font-size: 16px; font-weight: bold; margin-top: 2px; }
        .ref { font-family: monospace; background: #e8e8e8; padding: 4px 8px; border-radius: 4px; font-size: 13px; }
        .footer { margin-top: 24px; font-size: 12px; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <h2 style="margin:0">Appointment Confirmed</h2>
    </div>
    <div class="body">
        <p>Hi {{ $appointment->name }}, your appointment has been booked. Here are your details:</p>

        <div class="detail">
            <div class="label">Service</div>
            <div class="value">{{ $appointment->service->title }}</div>
        </div>

        <div class="detail">
            <div class="label">With</div>
            <div class="value">{{ $appointment->employee->name }}</div>
        </div>

        <div class="detail">
            <div class="label">Date & Time</div>
            <div class="value">{{ $appointment->starts_at->format('l, F j, Y \a\t g:i A') }}</div>
        </div>

        <div class="detail">
            <div class="label">Duration</div>
            <div class="value">{{ $appointment->service->duration }} minutes</div>
        </div>

        <div class="detail" style="margin-top: 16px;">
            <div class="label">Booking Reference</div>
            <div class="value"><span class="ref">{{ $appointment->uuid }}</span></div>
        </div>

        <p style="margin-top: 24px; color: #555;">
            Need to cancel? Visit the website and use your booking reference and this email address to look up your appointment.
        </p>

        <div class="footer">
            You received this email because an appointment was booked with this email address.
        </div>
    </div>
</body>
</html>
