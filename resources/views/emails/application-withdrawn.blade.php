<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Withdrawn</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 32px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #1e3a5f; padding: 28px 32px; }
        .header h1 { color: #ffffff; font-size: 20px; margin: 0; }
        .header p { color: #93c5fd; font-size: 13px; margin: 4px 0 0; }
        .body { padding: 28px 32px; color: #374151; font-size: 15px; line-height: 1.6; }
        .alert-card {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-left: 4px solid #f97316;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 20px 0;
            font-size: 14px;
            color: #7c2d12;
        }
        .alert-card strong { display: block; font-size: 15px; margin-bottom: 4px; color: #9a3412; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        td { padding: 8px 0; font-size: 14px; vertical-align: top; border-bottom: 1px solid #f1f5f9; }
        td:first-child { color: #6b7280; width: 40%; font-weight: 600; }
        .footer { background: #f9fafb; border-top: 1px solid #e5e7eb; padding: 16px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>Application Withdrawn</h1>
            <p>Workopia &rsaquo; Recruitment Notification</p>
        </div>
        <div class="body">
            <p>Hi there,</p>
            <p>An applicant has withdrawn their application for the position of <strong>{{ $job->title }}</strong>.</p>

            <div class="alert-card">
                <strong>&#9888; Withdrawal Notice</strong>
                {{ $applicant->full_name }} withdrew their application on {{ $applicant->withdrawn_at?->format('jS M Y \a\t h:i A') }}.
            </div>

            <p><strong>Applicant Details:</strong></p>
            <table>
                <tr>
                    <td>Full Name</td>
                    <td>{{ $applicant->full_name }}</td>
                </tr>
                <tr>
                    <td>Email</td>
                    <td>{{ $applicant->contact_email }}</td>
                </tr>
                <tr>
                    <td>Phone</td>
                    <td>{{ $applicant->contact_phone ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>Position</td>
                    <td>{{ $job->title }}</td>
                </tr>
                <tr>
                    <td>Applied On</td>
                    <td>{{ $applicant->created_at?->format('jS M Y') }}</td>
                </tr>
                <tr>
                    <td>Withdrawn On</td>
                    <td>{{ $applicant->withdrawn_at?->format('jS M Y, h:i A') }}</td>
                </tr>
            </table>

            <p style="color:#6b7280; font-size:13px; margin-top:8px;">
                You may wish to review your pipeline and consider other applicants for this role.
            </p>
        </div>
        <div class="footer">
            This is an automated message from Workopia. Please do not reply to this email.
        </div>
    </div>
</body>
</html>
