<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Status Update</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 32px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #1e3a5f; padding: 28px 32px; }
        .header h1 { color: #ffffff; font-size: 20px; margin: 0; }
        .header p { color: #93c5fd; font-size: 13px; margin: 4px 0 0; }
        .body { padding: 28px 32px; color: #374151; font-size: 15px; line-height: 1.6; }
        .status-badge { display: inline-block; padding: 6px 18px; border-radius: 999px; font-weight: 700; font-size: 15px; margin: 16px 0; }
        .status-scheduled  { background: #dbeafe; color: #1d4ed8; }
        .status-in_review  { background: #fef3c7; color: #92400e; }
        .status-selected   { background: #d1fae5; color: #065f46; }
        .status-not_selected { background: #fee2e2; color: #991b1b; }
        .footer { background: #f9fafb; border-top: 1px solid #e5e7eb; padding: 16px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>Application Status Update</h1>
            <p>Workopia Job Platform</p>
        </div>
        <div class="body">
            <p>Hi <strong>{{ $applicant->full_name }}</strong>,</p>
            <p>Your application status for <strong>{{ $applicant->job->title ?? 'the position' }}</strong> has been updated:</p>

            <div>
                <span class="status-badge status-{{ $newStatus }}">{{ $statusLabel }}</span>
            </div>

            @if($newStatus === 'selected')
                <p>Congratulations! The recruitment team has selected you to move forward in the process. You will hear from them shortly with further details.</p>
            @elseif($newStatus === 'in_review')
                <p>Your application is currently being reviewed by the recruitment team. We will keep you updated on your progress.</p>
            @elseif($newStatus === 'scheduled_interview')
                <p>An interview has been scheduled for your application. The recruitment team will be in touch with further details.</p>
            @elseif($newStatus === 'not_selected')
                <p>Thank you for your interest and time. After careful consideration, the team has decided not to move forward with your application at this time. We encourage you to apply for future openings.</p>
            @endif

            <p style="color:#6b7280; font-size:13px; margin-top:24px;">Applied for: {{ $applicant->job->title ?? 'N/A' }}</p>
        </div>
        <div class="footer">
            This is an automated message from Workopia. Please do not reply to this email.
        </div>
    </div>
</body>
</html>
