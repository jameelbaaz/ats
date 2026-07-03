<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Workopia Job Application</title>
</head>
<body>
     <p> <strong>Job Title : {{ $job->title }}</strong></p>
     <p> <strong>Job Application Details</p>
     <p> <strong>Full Name :</strong> {{ $application->full_name }}</p>
     <p> <strong>Contact No. :</strong> {{ $application->contact_phone }}</p>
     <p> <strong>Email :</strong> {{ $application->contact_email }}</p>
     <p> <strong>Message :</strong> {{ $application->message }}</p>
     <p> <strong>Location :</strong> {{ $application->location }}</p>
</body>
</html>