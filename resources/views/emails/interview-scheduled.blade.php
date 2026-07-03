<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interview Scheduled</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 32px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #1e3a5f; padding: 28px 32px; }
        .header h1 { color: #ffffff; font-size: 20px; margin: 0; }
        .header p { color: #93c5fd; font-size: 13px; margin: 4px 0 0; }
        .body { padding: 28px 32px; color: #374151; font-size: 15px; line-height: 1.6; }
        .interview-card {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid #2563eb;
            border-radius: 8px;
            padding: 18px 20px;
            margin: 20px 0;
        }
        .interview-card .label { font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #2563eb; margin-bottom: 4px; }
        .interview-card .value { font-size: 20px; font-weight: 800; color: #1e3a5f; }
        .interview-card .subvalue { font-size: 14px; color: #374151; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        td { padding: 7px 0; font-size: 14px; vertical-align: top; border-bottom: 1px solid #f1f5f9; }
        td:first-child { color: #6b7280; width: 40%; font-weight: 600; }
        .footer { background: #f9fafb; border-top: 1px solid #e5e7eb; padding: 16px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>Interview Scheduled</h1>
            <p>Workopia Job Platform</p>
        </div>
        <div class="body">
            <p>Hi <strong>{{ $applicant->full_name }}</strong>,</p>
            <p>Great news! Your interview for <strong>{{ $applicant->job->title ?? 'the position' }}</strong> has been scheduled.</p>

            <div class="interview-card">
                <div class="label">Interview Date &amp; Time</div>
                <div class="value">{{ $scheduledAt->format('l, jS F Y') }}</div>
                <div class="subvalue">at {{ $scheduledAt->format('h:i A') }}</div>
            </div>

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

            @if($applicant->meeting_link)
            <p style="margin:20px 0 6px;">
                <strong>Meeting Link:</strong>
            </p>
            <p style="margin:0 0 16px;">
                <a href="{{ $applicant->meeting_link }}"
                   style="display:inline-flex;align-items:center;gap:8px;background:#2563eb;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;font-weight:700;font-size:14px;">
                    &#x1F4F9; Join Interview Meeting
                </a>
            </p>
            <p style="font-size:12px;color:#9ca3af;word-break:break-all;">{{ $applicant->meeting_link }}</p>
            @endif

            <p>Please make sure to be available at the scheduled time. If you have any questions or need to reschedule, please contact the recruitment team as soon as possible.</p>
            <p>We look forward to speaking with you!</p>
        </div>
        <div class="footer">
            This is an automated message from Workopia. Please do not reply to this email.
        </div>
    </div>
</body>
</html>
