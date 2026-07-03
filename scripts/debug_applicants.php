<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Applicant;
use App\Models\Job;
use Illuminate\Support\Facades\DB;

function out(string $label, $value): void
{
    if (is_array($value) || is_object($value)) {
        $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    echo str_pad($label, 34) . ': ' . $value . PHP_EOL;
}

out('DB connection', (string) DB::connection()->getName());
out('DB database', (string) DB::connection()->getDatabaseName());

$applicantsTotal = Applicant::count();
$jobsTotal = Job::count();

out('Applicants total', $applicantsTotal);
out('Jobs total', $jobsTotal);

$applicantsWithJob = Applicant::whereHas('job')->count();
out('Applicants with job', $applicantsWithJob);

$applicantsMissingJob = Applicant::whereDoesntHave('job')->count();
out('Applicants missing job', $applicantsMissingJob);

$applicantsWithRecruiterRoleOwner = Applicant::whereHas('job.user.roles', function ($roleQuery) {
    $roleQuery->whereIn('name', ['Recruiter', 'Senior Recruiter']);
})->count();
out('Applicants w/ recruiter-owned job', $applicantsWithRecruiterRoleOwner);

$jobOwnerIds = Applicant::query()
    ->select('job_listings.user_id')
    ->join('job_listings', 'job_listings.id', '=', 'applicants.job_id')
    ->distinct()
    ->pluck('job_listings.user_id')
    ->map(fn ($id) => (int) $id)
    ->all();

if (! empty($jobOwnerIds)) {
    $ownerRoles = DB::table('model_has_roles')
        ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
        ->where('model_has_roles.model_type', '=', 'App\\Models\\User')
        ->whereIn('model_has_roles.model_id', $jobOwnerIds)
        ->select(['model_has_roles.model_id as user_id', 'roles.name as role'])
        ->orderBy('model_has_roles.model_id')
        ->orderBy('roles.name')
        ->get()
        ->groupBy('user_id')
        ->map(fn ($rows) => $rows->pluck('role')->values()->all())
        ->all();

    out('Applicant job owner IDs', $jobOwnerIds);
    out('Owner roles (by user_id)', $ownerRoles);
}

$sample = Applicant::with(['job:id,title,user_id', 'job.user:id,name,email'])
    ->latest('id')
    ->limit(5)
    ->get()
    ->map(function (Applicant $a) {
        return [
            'id' => $a->id,
            'job_id' => $a->job_id,
            'job_user_id' => $a->job?->user_id,
            'job_title' => $a->job?->title,
            'full_name' => $a->full_name,
            'contact_email' => $a->contact_email,
        ];
    })
    ->all();

out('Latest applicants (5)', $sample);
