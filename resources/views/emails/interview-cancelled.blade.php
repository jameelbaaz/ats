<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interview Cancelled</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 32px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #7f1d1d; padding: 28px 32px; }
        .header h1 { color: #ffffff; font-size: 20px; margin: 0; }
        .header p { color: #fca5a5; font-size: 13px; margin: 4px 0 0; }
        .body { padding: 28px 32px; color: #374151; font-size: 15px; line-height: 1.6; }
        .notice-card {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-left: 4px solid #ea580c;
            border-radius: 8px;
            padding: 18px 20px;
            margin: 20px 0;
        }
        .notice-card .label { font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #ea580c; margin-bottom: 4px; }
        .notice-card .value { font-size: 16px; font-weight: 700; color: #7c2d12; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        td { padding: 7px 0; font-size: 14px; vertical-align: top; border-bottom: 1px solid #f1f5f9; }
        td:first-child { color: #6b7280; width: 40%; font-weight: 600; }
        .footer { background: #f9fafb; border-top: 1px solid #e5e7eb; padding: 16px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>Interview Cancelled</h1>
            <p>Workopia Job Platform</p>
        </div>
        <div class="body">
            <p>Hi <strong>{{ $applicant->full_name }}</strong>,</p>
            <p>We wanted to let you know that your scheduled interview for <strong>{{ $applicant->job->title ?? 'the position' }}</strong> has been <strong>cancelled</strong> and will be rescheduled.</p>

            @if($previousScheduledAt)
            <div class="notice-card">
                <div class="label">Previously Scheduled</div>
                <div class="value">{{ $previousScheduledAt->format('l, jS F Y') }} at {{ $previousScheduledAt->format('h:i A') }}</div>
            </div>
            @endif

            <p>Our recruitment team will be in touch shortly with a new interview date and time. We apologise for any inconvenience this may cause.</p>

            <p><strong>Your application details:</strong></p>
            <table>
                <tr>
                    <td>Position</td>
                    <td>{{ $applicant->job->title ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>Contact Email</td>
                    <td>{{ $applicant->contact_email }}</td>
                </tr>
                @if($applicant->contact_phone)
                <tr>
                    <td>Contact Phone</td>
                    <td>{{ $applicant->contact_phone }}</td>
                </tr>
                @endif
            </table>

            <p>If you have any questions, please don't hesitate to contact the recruitment team.</p>
            <p>Thank you for your patience!</p>
        </div>
        <div class="footer">
            This is an automated message from Workopia. Please do not reply to this email.
        </div>
    </div>
</body>
</html>
