<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Received</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 32px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #1e3a5f; padding: 28px 32px; }
        .header h1 { color: #ffffff; font-size: 20px; margin: 0; }
        .header p { color: #93c5fd; font-size: 13px; margin: 4px 0 0; }
        .body { padding: 28px 32px; color: #374151; font-size: 15px; line-height: 1.6; }
        .highlight { background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px 16px; border-radius: 4px; margin: 20px 0; }
        .highlight strong { display: block; color: #1d4ed8; font-size: 17px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        td { padding: 8px 0; font-size: 14px; vertical-align: top; }
        td:first-child { color: #6b7280; width: 40%; font-weight: 600; }
        .footer { background: #f9fafb; border-top: 1px solid #e5e7eb; padding: 16px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>Application Received</h1>
            <p>Workopia Job Platform</p>
        </div>
        <div class="body">
            <p>Hi <strong>{{ $application->full_name }}</strong>,</p>
            <p>Thank you for applying! We have received your application for the following position:</p>

            <div class="highlight">
                <strong>{{ $job->title }}</strong>
                @if($job->company ?? null)
                    {{ $job->company }}
                @endif
            </div>

            <p><strong>Your application details:</strong></p>
            <table>
                <tr>
                    <td>Contact Email</td>
                    <td>{{ $application->contact_email }}</td>
                </tr>
                @if($application->contact_phone)
                <tr>
                    <td>Contact Phone</td>
                    <td>{{ $application->contact_phone }}</td>
                </tr>
                @endif
                @if($application->location)
                <tr>
                    <td>Location</td>
                    <td>{{ $application->location }}</td>
                </tr>
                @endif
                @if($application->notice_period)
                <tr>
                    <td>Notice Period</td>
                    <td>{{ $application->notice_period }}</td>
                </tr>
                @endif
                <tr>
                    <td>Applied On</td>
                    <td>{{ now()->format('jS M Y') }}</td>
                </tr>
            </table>

            <p>Our recruitment team will review your application and reach out to you with next steps. We appreciate your interest and wish you the best!</p>
        </div>
        <div class="footer">
            This is an automated message from Workopia. Please do not reply to this email.
        </div>
    </div>
</body>
</html>
