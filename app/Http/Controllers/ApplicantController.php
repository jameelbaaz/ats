<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Applicant;
use App\Models\Job;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;

use App\Mail\ApplicationReceived;
use App\Mail\ApplicationWithdrawn;
use App\Mail\JobApplied;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApplicantController extends Controller
{
    
    protected function normalizeCandidateEmail(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    protected function normalizeCandidateSearch(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    protected function applyCandidateSearchFilter($query, string $candidateNameSearch): void
    {
        $query->whereRaw('LOWER(full_name) LIKE ?', ['%'.$candidateNameSearch.'%']);
    }

    protected function resolveOwnedActivity(Applicant $applicant, int $activityId): Activity
    {
        $activity = Activity::where('id', $activityId)->firstOrFail();

        if ((int) $activity->applicant_id !== (int) $applicant->id) {
            abort(404);
        }

        return $activity;
    }

    protected function ensureActivityOwnedByCurrentRecruiter(Activity $activity): void
    {
        if ((int) $activity->owner_id !== (int) auth()->id()) {
            abort(403, 'Only the recruiter who wrote this activity can modify it.');
        }
    }

    protected function activityRedirect(Request $request, string $messageKey, string $message): RedirectResponse
    {
        $candidateEmail = $this->normalizeCandidateEmail($request->input('candidate_email'));
        $candidateName = trim((string) $request->input('candidate_name', ''));
        $applicationId = (int) $request->input('application_id', 0);
        $jobId = (int) $request->input('job_id', 0);

        $params = [];

        if ($jobId > 0) {
            $params['job_id'] = $jobId;
        }

        if ($candidateEmail !== '') {
            $params['candidate_email'] = $candidateEmail;
        }

        if ($candidateName !== '') {
            $params['candidate_name'] = $candidateName;
        }

        if ($applicationId > 0) {
            $params['application_id'] = $applicationId;
        }

        if (! empty($params)) {
            return redirect()->route('applicants.activity', $params)->with($messageKey, $message);
        }

        return redirect()->back()->with($messageKey, $message);
    }

    protected function formatDuration(Carbon $from, Carbon $to): string
    {
        if ($to->lt($from)) {
            return '0 minutes';
        }

        $minutes = $from->diffInMinutes($to);
        $days = intdiv($minutes, 1440);
        $minutes %= 1440;
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = $days.' day'.($days > 1 ? 's' : '');
        }
        if ($hours > 0) {
            $parts[] = $hours.' hour'.($hours > 1 ? 's' : '');
        }
        if ($mins > 0) {
            $parts[] = $mins.' minute'.($mins > 1 ? 's' : '');
        }

        return empty($parts) ? '0 minutes' : implode(' ', $parts);
    }

    protected function resolvedActivityAt(Activity $activity, Carbon $appliedAt): Carbon
    {
        $now = now();
        $maxAllowed = $now->copy()->addMinutes(2);

        $activityAt = $activity->activity_at ? Carbon::parse($activity->activity_at) : null;
        $createdAt = $activity->created_at ? Carbon::parse($activity->created_at) : null;

        if (! $activityAt) {
            $activityAt = $createdAt?->copy() ?? $now->copy();
        }

        $invalid = $activityAt->lt($appliedAt) || $activityAt->gt($maxAllowed);

        if ($invalid && $createdAt && $createdAt->gte($appliedAt) && $createdAt->lte($maxAllowed)) {
            return $createdAt->copy();
        }

        if ($activityAt->lt($appliedAt)) {
            return $appliedAt->copy();
        }

        if ($activityAt->gt($maxAllowed)) {
            return $now->copy();
        }

        return $activityAt->copy();
    }

    protected function resolveOwnedApplicant(int $id): Applicant
    {
        return $this->ownedApplicantQuery()
            ->where('id', $id)
            ->firstOrFail();
    }

    protected function resolveMyApplication(int $id): Applicant
    {
        return Applicant::query()
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();
    }

    protected function ownedApplicantQuery()
    {
        return Applicant::query()->visibleToRecruiter()->with('job:id,title,user_id');
    }

    public function pipeline(): View
    {
        $applicants = $this->ownedApplicantQuery()
            ->latest()
            ->get();

        return view('applicants.pipeline', compact('applicants'));
    }

    public function scheduledInterviews(): View
    {
        $upcoming = $this->ownedApplicantQuery()
            ->whereNotNull('interview_scheduled_at')
            ->where('interview_scheduled_at', '>=', now()->startOfDay())
            ->with('job:id,title')
            ->orderBy('interview_scheduled_at')
            ->get();

        $past = $this->ownedApplicantQuery()
            ->whereNotNull('interview_scheduled_at')
            ->where('interview_scheduled_at', '<', now()->startOfDay())
            ->with('job:id,title')
            ->orderByDesc('interview_scheduled_at')
            ->limit(50)
            ->get();

        $todayCount          = $upcoming->filter(fn ($a) => $a->interview_scheduled_at->isToday())->count();
        $pendingFeedbackCount = $past->whereNull('interview_outcome')->count();

        return view('applicants.scheduled-interviews', compact('upcoming', 'past', 'todayCount', 'pendingFeedbackCount'));
    }

    public function saveInterviewFeedback(Request $request, Applicant $applicant): RedirectResponse
    {
        abort_unless($this->ownedApplicantQuery()->where('id', $applicant->id)->exists(), 403);

        $validated = $request->validate([
            'interview_outcome' => 'required|in:passed,failed,on_hold,no_show',
            'interview_feedback' => 'nullable|string|max:2000',
        ]);

        $applicant->update($validated);

        return redirect()->back()->with('success', 'Feedback saved for ' . $applicant->full_name . '.');
    }

    public function myApplications(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $view = in_array($request->query('view'), ['active', 'hidden', 'all'], true)
            ? $request->query('view')
            : 'active';
        $isHiddenView = $view === 'hidden';
        $isActiveView = $view === 'active';
        $isAllView = $view === 'all';
        $allowedStatuses = ['scheduled_interview', 'in_review', 'selected', 'not_selected'];

        $baseQuery = Applicant::query()
            ->with('job:id,title,company_name,city,state')
            ->where('user_id', auth()->id())
            ->when(! $isAllView, function ($query) use ($isHiddenView) {
                $query->where('is_hidden', $isHiddenView);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('job', function ($jobQuery) use ($search) {
                    $jobQuery->where(function ($innerJobQuery) use ($search) {
                        $innerJobQuery
                            ->where('title', 'like', '%'.$search.'%')
                            ->orWhere('company_name', 'like', '%'.$search.'%');
                    });
                });
            });

        $applications = (clone $baseQuery)
            ->when(in_array($status, $allowedStatuses, true), function ($query) use ($status) {
                if ($status === 'scheduled_interview') {
                    $query->where(function ($statusQuery) {
                        $statusQuery
                            ->whereNull('status')
                            ->orWhere('status', '')
                            ->orWhere('status', 'scheduled_interview');
                    });

                    return;
                }

                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $rawCounts = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status IS NULL OR status = '' OR status = 'scheduled_interview' THEN 1 ELSE 0 END) as scheduled_interview,
                SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END) as in_review,
                SUM(CASE WHEN status = 'selected' THEN 1 ELSE 0 END) as selected,
                SUM(CASE WHEN status IN ('not_selected','rejected') THEN 1 ELSE 0 END) as not_selected
            ")
            ->first();

        $counts = [
            'total'               => (int) ($rawCounts->total ?? 0),
            'scheduled_interview' => (int) ($rawCounts->scheduled_interview ?? 0),
            'in_review'           => (int) ($rawCounts->in_review ?? 0),
            'selected'            => (int) ($rawCounts->selected ?? 0),
            'not_selected'        => (int) ($rawCounts->not_selected ?? 0),
        ];

        return view('applicants.my-applications', compact('applications', 'search', 'status', 'counts', 'view', 'isHiddenView', 'isActiveView', 'isAllView'));
    }

    public function show(Applicant $applicant): View
    {
        $applicant = Applicant::query()
            ->visibleToRecruiter()
            ->with([
                'user:id,name,email,phone',
                'job:id,title,company_name,city,state,job_type,remote,user_id,contact_email,contact_phone,company_logo,company_website',
                'job.user:id,name,email',
                'activities' => function ($query) {
                    $query->with([
                        'owner:id,name',
                        'replies.owner:id,name',
                    ])
                        ->orderByDesc('activity_at')
                        ->orderByDesc('created_at');
                },
            ])
            ->where('id', $applicant->id)
            ->firstOrFail();

        $statusLabels = [
            'scheduled_interview' => 'Interview Scheduled',
            'in_review' => 'In Review',
            'selected' => 'Selected',
            'not_selected' => 'Not Selected',
            'rejected' => 'Not Selected',
        ];
        $normalizedStatus = $applicant->status ?: 'scheduled_interview';
        $statusLabel = $statusLabels[$normalizedStatus] ?? ucfirst(str_replace('_', ' ', $normalizedStatus));
        $statusClass = match ($normalizedStatus) {
            'selected' => 'bg-green-100 text-green-700 border-green-200',
            'in_review' => 'bg-amber-100 text-amber-700 border-amber-200',
            'not_selected', 'rejected' => 'bg-red-100 text-red-700 border-red-200',
            default => 'bg-blue-100 text-blue-700 border-blue-200',
        };
        $resumeUrl = $applicant->resume_path ? route('applicants.resume', $applicant) : null;

        return view('applicants.show', compact('applicant', 'statusLabel', 'statusClass', 'resumeUrl'));
    }

    // @desc stream a resume to an authorized viewer (the applicant who owns it,
    //       or a recruiter allowed to see this application)
    // @route::get /applicants/{applicant}/resume
    public function resume(Applicant $applicant): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $isOwner = (int) $applicant->user_id === (int) auth()->id();

        if (! $isOwner && ! Applicant::query()->visibleToRecruiter()->whereKey($applicant->id)->exists()) {
            abort(403);
        }

        $disk = $applicant->resumeDisk();

        abort_unless($disk !== null, 404);

        $downloadName = (Str::slug((string) $applicant->full_name) ?: 'applicant').'-resume.pdf';

        return Storage::disk($disk)->response($applicant->resume_path, $downloadName);
    }



    

    public function withdraw(Request $request, Applicant $applicant): RedirectResponse
    {
        $application = $this->resolveMyApplication((int) $applicant->id);

        if ($application->withdrawn_at) {
            return redirect()
                ->route('applicants.my-applications', $request->only(['search', 'status', 'page', 'view']))
                ->with('error', 'This application has already been withdrawn.');
        }

        if (in_array($application->status, ['selected', 'not_selected'], true)) {
            return redirect()
                ->route('applicants.my-applications', $request->only(['search', 'status', 'page', 'view']))
                ->with('error', 'You cannot withdraw an application after a final decision has been made.');
        }

        $application->forceFill(['withdrawn_at' => now()])->save();

        $application->loadMissing('job.user');

        try {
            if ($application->job?->user?->email) {
                Mail::to($application->job->user->email)->send(new ApplicationWithdrawn($application, $application->job));
            }
        } catch (\Throwable) {}

        return redirect()
            ->route('applicants.my-applications', $request->only(['search', 'status', 'page', 'view']))
            ->with('success', 'Your application has been withdrawn successfully.');
    }

    public function cancelWithdrawal(Request $request, Applicant $applicant): RedirectResponse
    {
        $application = $this->resolveMyApplication((int) $applicant->id);

        if (! $application->withdrawn_at) {
            return redirect()
                ->route('applicants.my-applications', $request->only(['search', 'status', 'page', 'view']))
                ->with('error', 'This application has not been withdrawn.');
        }

        $application->forceFill(['withdrawn_at' => null])->save();

        return redirect()
            ->route('applicants.my-applications', $request->only(['search', 'status', 'page', 'view']))
            ->with('success', 'Your withdrawal has been cancelled. Your application is active again.');
    }

    public function hide(Request $request, Applicant $applicant): RedirectResponse
    {
        $application = $this->resolveMyApplication((int) $applicant->id);

        if (! $application->is_hidden) {
            $application->forceFill([
                'is_hidden' => true,
            ])->save();
        }

        return redirect()
            ->route('applicants.my-applications', $request->only(['search', 'status', 'page', 'view']))
            ->with('success', 'Application hidden from your list.');
    }

    public function unhide(Request $request, Applicant $applicant): RedirectResponse
    {
        $application = $this->resolveMyApplication((int) $applicant->id);

        if ($application->is_hidden) {
            $application->forceFill([
                'is_hidden' => false,
            ])->save();
        }

        return redirect()
            ->route('applicants.my-applications', $request->only(['search', 'status', 'page', 'view']))
            ->with('success', 'Application restored to your visible list.');
    }

    public function activity(Request $request): View
    {
        $selectedJobId = (int) $request->query('job_id', 0);
        $selectedApplicationId = (int) $request->query('application_id', 0);
        $selectedCandidateEmail = $this->normalizeCandidateEmail($request->query('candidate_email'));
        $selectedCandidateName = trim((string) $request->query('candidate_name', ''));
        $candidateNameSearch = $this->normalizeCandidateSearch($selectedCandidateName);

        $baseOwnedApplicants = $this->ownedApplicantQuery();

        $jobOptions = (clone $baseOwnedApplicants)
            ->select('job_id')
            ->selectRaw('COUNT(*) as applicants_count')
            ->with('job:id,title')
            ->groupBy('job_id')
            ->get()
            ->map(function ($row) {
                return (object) [
                    'id' => (int) $row->job_id,
                    'title' => $row->job->title ?? 'N/A',
                    'applicants_count' => (int) ($row->applicants_count ?? 0),
                ];
            })
            ->sortBy('title')
            ->values();

        $scopedApplicantsQuery = (clone $baseOwnedApplicants)
            ->when($selectedJobId > 0, function ($query) use ($selectedJobId) {
                $query->where('job_id', $selectedJobId);
            })
            ->when($candidateNameSearch !== '', function ($query) use ($candidateNameSearch) {
                $this->applyCandidateSearchFilter($query, $candidateNameSearch);
            });

        if ($selectedApplicationId > 0) {
            $selectedFromScoped = (clone $scopedApplicantsQuery)
                ->where('id', $selectedApplicationId)
                ->first(['id', 'contact_email']);

            if ($selectedFromScoped) {
                $selectedCandidateEmail = $this->normalizeCandidateEmail($selectedFromScoped->contact_email);
            } else {
                $selectedApplicationId = 0;
            }
        }

        $candidateSummariesQuery = (clone $scopedApplicantsQuery)
            ->select('contact_email')
            ->selectRaw('MAX(full_name) as name')
            ->selectRaw('COUNT(*) as jobs_count')
            ->selectRaw('MAX(created_at) as latest_created_at')
            ->whereNotNull('contact_email')
            ->where('contact_email', '!=', '')
            ->groupBy('contact_email');

        if ($candidateNameSearch !== '') {
            $candidateSummariesQuery
                ->selectRaw(
                    "MIN(CASE
                        WHEN LOWER(full_name) = ? THEN 0
                        WHEN LOWER(full_name) LIKE ? THEN 1
                        ELSE 2
                    END) as match_priority",
                    [
                        $candidateNameSearch,
                        $candidateNameSearch.'%',
                    ]
                )
                ->orderBy('match_priority');
        }

        $candidateSummaries = $candidateSummariesQuery
            ->orderByDesc('latest_created_at')
            ->get()
            ->map(function ($row) {
                return (object) [
                    'candidate_email' => $this->normalizeCandidateEmail($row->contact_email),
                    'name' => $row->name,
                    'email' => $row->contact_email,
                    'jobs_count' => (int) $row->jobs_count,
                ];
            })
            ->filter(function ($candidate) {
                return $candidate->candidate_email !== '';
            })
            ->values();

        if (
            $selectedCandidateEmail !== '' &&
            ! $candidateSummaries->contains(function ($candidate) use ($selectedCandidateEmail) {
                return (string) $candidate->candidate_email === $selectedCandidateEmail;
            })
        ) {
            $selectedCandidateEmail = '';
        }

        if ($selectedCandidateEmail === '' && $candidateSummaries->isNotEmpty()) {
            $selectedCandidateEmail = (string) $candidateSummaries->first()->candidate_email;
        }

        $applicationsForCandidate = (clone $scopedApplicantsQuery)
            ->when($selectedCandidateEmail !== '', function ($query) use ($selectedCandidateEmail) {
                $query->where('contact_email', $selectedCandidateEmail);
            })
            ->orderByDesc('created_at')
            ->get()
            ->values();

        if (! $selectedApplicationId && $applicationsForCandidate->isNotEmpty()) {
            $selectedApplicationId = (int) $applicationsForCandidate->first()->id;
        }

        $selectedApplicant = $applicationsForCandidate->firstWhere('id', $selectedApplicationId);
        if (! $selectedApplicant && $applicationsForCandidate->isNotEmpty()) {
            $selectedApplicant = $applicationsForCandidate->first();
        }

        $activitiesForSelectedApplication = collect();
        $latestActivity = null;
        $timeToNextActivity = null;
        $totalProcessTime = null;

        if ($selectedApplicant) {
            $activitiesForSelectedApplication = Activity::with('owner:id,name')
                ->where('applicant_id', $selectedApplicant->id)
                ->orderBy('activity_at')
                ->orderBy('created_at')
                ->get()
                ->values();

            $appliedAt = Carbon::parse($selectedApplicant->created_at);
            $previousAt = $appliedAt->copy();

            $activitiesForSelectedApplication = $activitiesForSelectedApplication->map(function ($activity) use ($appliedAt, &$previousAt) {
                $resolvedAt = $this->resolvedActivityAt($activity, $appliedAt);
                $activity->activity_at = $resolvedAt;
                $activity->duration_from_applied = $this->formatDuration($appliedAt, $resolvedAt);
                $activity->duration_from_previous = $this->formatDuration($previousAt, $resolvedAt);
                $previousAt = $resolvedAt->copy();

                return $activity;
            })->sortBy('activity_at')->values();

            $latestActivity = $activitiesForSelectedApplication->last();
            $firstActivity = $activitiesForSelectedApplication->first();

            if ($firstActivity) {
                $timeToNextActivity = $this->formatDuration(
                    Carbon::parse($selectedApplicant->created_at),
                    $firstActivity->activity_at
                );
            } else {
                $timeToNextActivity = $this->formatDuration(
                    Carbon::parse($selectedApplicant->created_at),
                    now()
                );
            }

            $appliedAt = Carbon::parse($selectedApplicant->created_at);
            $processEndAt = null;
            $statusUpdatedAt = Carbon::parse($selectedApplicant->updated_at);

            if (in_array($selectedApplicant->status, ['selected', 'not_selected', 'rejected'], true)) {
                if ($latestActivity) {
                    $processEndAt = $latestActivity->activity_at->gt($statusUpdatedAt)
                        ? $latestActivity->activity_at
                        : $statusUpdatedAt;
                } else {
                    // If no activity exists, keep both duration cards aligned to "now".
                    $processEndAt = now();
                }
            } else {
                $processEndAt = $latestActivity
                    ? $latestActivity->activity_at
                    : now();
            }

            $totalProcessTime = $this->formatDuration($appliedAt, $processEndAt);
        }

        $selectedCandidate = $selectedApplicant
            ? (object) [
                'name' => $selectedApplicant->full_name,
                'email' => $selectedApplicant->contact_email,
                'phone' => $selectedApplicant->contact_phone,
            ]
            : null;

        return view('applicants.activity', compact(
            'jobOptions',
            'selectedJobId',
            'candidateSummaries',
            'selectedCandidateEmail',
            'selectedCandidateName',
            'selectedApplicationId',
            'applicationsForCandidate',
            'selectedApplicant',
            'selectedCandidate',
            'activitiesForSelectedApplication',
            'latestActivity',
            'timeToNextActivity',
            'totalProcessTime'
        ));
    }

    public function storeActivity(Request $request, Applicant $applicant): RedirectResponse
    {
        $data = $request->validate([
            'activity_title' => 'required|string|max:255',
            'activity_notes' => 'nullable|string|max:3000',
            'job_id' => 'nullable|integer',
            'candidate_email' => 'nullable|email',
            'application_id' => 'nullable|integer',
        ]);

        $ownedApplicant = $this->resolveOwnedApplicant($applicant->id);

        $activityAt = now();

        Activity::create([
            'applicant_id' => $ownedApplicant->id,
            'job_id' => $ownedApplicant->job_id,
            'user_id' => $ownedApplicant->user_id,
            'owner_id' => auth()->id(),
            'title' => $data['activity_title'],
            'notes' => $data['activity_notes'] ?? null,
            'activity_at' => $activityAt,
        ]);

        return $this->activityRedirect($request, 'success', 'Activity added successfully.');
    }

    public function updateActivity(Request $request, Applicant $applicant, Activity $activity): RedirectResponse
    {
        $data = $request->validate([
            'activity_title' => 'required|string|max:255',
            'activity_notes' => 'nullable|string|max:3000',
            'job_id' => 'nullable|integer',
            'candidate_email' => 'nullable|email',
            'application_id' => 'nullable|integer',
        ]);

        $ownedApplicant = $this->resolveOwnedApplicant($applicant->id);
        $ownedActivity = $this->resolveOwnedActivity($ownedApplicant, $activity->id);
        $this->ensureActivityOwnedByCurrentRecruiter($ownedActivity);

        $activityAt = now();

        $ownedActivity->title = $data['activity_title'];
        $ownedActivity->notes = $data['activity_notes'] ?? null;
        $ownedActivity->activity_at = $activityAt;
        $ownedActivity->save();

        return $this->activityRedirect($request, 'success', 'Activity updated successfully.');
    }

    public function deleteActivity(Request $request, Applicant $applicant, Activity $activity): RedirectResponse
    {
        $ownedApplicant = $this->resolveOwnedApplicant($applicant->id);
        $ownedActivity = $this->resolveOwnedActivity($ownedApplicant, $activity->id);
        $this->ensureActivityOwnedByCurrentRecruiter($ownedActivity);

        $ownedActivity->delete();

        return $this->activityRedirect($request, 'success', 'Activity entry deleted successfully.');
    }

    //@desc store new job application
    //@route::post /jobs/job/apply
    public function store(Request $request, Job $job):RedirectResponse {
        $user = auth()->user();

        if (! $user) {
            abort(403);
        }

        if (! $user->hasRole('Applicant')) {
            return redirect()->back()->with('error', 'Only applicants can apply for jobs.');
        }

        $latestApplication = Applicant::query()
            ->where('user_id', $user->id)
            ->latest()
            ->first();
        $latestResumePath = $latestApplication?->resume_path;

        // Prevent applying to expired jobs
        if ($job->isExpired()) {
            return redirect()->back()->with('error', 'Applications for this job are closed.');
        }

        // Check if user has already applied
        $existingApplication=Applicant::where('job_id', $job->id)->where('user_id', $user->id)->exists();
        if($existingApplication){
            return redirect()->back()->with('error', "You already applied to this job");
        }

        // Validate incoming data
         $validatedData = $request->validate([
             'contact_phone' => 'nullable|string',
             'message' => 'nullable|string',
             'location' => 'nullable|string',
             'resume'=>($latestResumePath ? 'nullable' : 'required').'|file|mimes:pdf|max:2048',
             'ctc_lpa' => 'required|numeric|max:55.5',
             'expected_salary_lpa' =>'required|numeric|max:55.5',
             'notice_period'=> 'required|string',
             'relevant_experience'=>'required|numeric|max:20',
             'skills'=>'required|string|max:1000',
             'data_retention_consent' => 'accepted',
 
         ]);
        
        //handle resume upload
        if($request->hasFile('resume')){
            $resume = $request->file('resume');

            if (! $resume || ! $resume->isValid()) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['resume' => 'Resume upload failed. Please upload the file again.']);
            }

            $tempPath = $resume->getPathname();
            if ($tempPath === '' || ! is_file($tempPath)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['resume' => 'Resume upload failed. Please upload the file again.']);
            }

            $resumePath = 'resumes/'.Str::uuid().'.'.$resume->getClientOriginalExtension();
            $stream = fopen($tempPath, 'rb');

            if (! is_resource($stream)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['resume' => 'Resume upload failed. Please upload the file again.']);
            }

            try {
                $stored = Storage::disk('local')->put($resumePath, $stream);
            } finally {
                fclose($stream);
            }

            if (! $stored) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['resume' => 'Resume upload failed. Please upload the file again.']);
            }

            unset($validatedData['resume']);
             $validatedData['resume_path'] = $resumePath;
         } elseif ($latestResumePath) {
             $validatedData['resume_path'] = $latestResumePath;
         }

         $validatedData['full_name'] = $user->name;
         $validatedData['contact_email'] = $user->email;
         $validatedData['contact_phone'] = $user->phone ?: $latestApplication?->contact_phone;
         $validatedData['data_retention_consent'] = $request->boolean('data_retention_consent');
         $validatedData['data_retention_consented_at'] = now();

         // store the application
         $application = new Applicant($validatedData);

         $application->job_id = $job->id;
        $application->user_id = $user->id;
        $application->status = 'in_review';
        $application->save();

        $job->loadMissing('user:id,email,name');

        // Notify the applicant that their application was received
        try {
            Mail::to($application->contact_email)->queue(new ApplicationReceived($application, $job));
        } catch (\Throwable) {}

        // Notify the recruiter who owns the job
        try {
            if ($job->user?->email) {
                Mail::to($job->user->email)->queue(new JobApplied($application, $job));
            }
        } catch (\Throwable) {}

        return redirect()->back()->with('success', 'Your Application has been sent successfully');
    }


    // @desc delete the job applicant
    // @route::delete /applicants/{applicant}
    public function destroy(Request $request, $id): RedirectResponse
    {
        if (! auth()->user()?->hasRole('Senior Recruiter')) {
            abort(403);
        }

        $applicant = $this->resolveOwnedApplicant((int) $id);
        $applicant->delete(); // soft delete — file kept for restore

        if ($request->query('from') === 'activity') {
            return $this->activityRedirect($request, 'success', 'Applicant moved to Trash.');
        }

        return redirect()->route('dashboard.recruitment')->with('success', 'Applicant moved to Trash.');
    }

    public function restore($id): RedirectResponse
    {
        $applicant = $this->resolveOwnedTrashedApplicant((int) $id);
        $applicant->restore();

        return redirect()->route('dashboard.trash')->with('success', 'Applicant restored successfully.');
    }

    public function forceDelete($id): RedirectResponse
    {
        if (! auth()->user()?->hasRole('Senior Recruiter')) {
            abort(403);
        }

        $applicant = $this->resolveOwnedTrashedApplicant((int) $id);

        $resumeDisk = $applicant->resumeDisk();
        if ($resumeDisk !== null) {
            Storage::disk($resumeDisk)->delete($applicant->resume_path);
        }

        $applicant->forceDelete();

        return redirect()->route('dashboard.trash')->with('success', 'Applicant permanently deleted.');
    }

    protected function resolveOwnedTrashedApplicant(int $id): \App\Models\Applicant
    {
        $user = auth()->user();
        $query = \App\Models\Applicant::withTrashed()->where('id', $id);

        if (! $user->hasRole('Senior Recruiter')) {
            $query->whereHas('job', fn ($q) => $q->visibleTo($user));
        }

        return $query->firstOrFail();
    }


    public function updateStatus(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|integer|exists:applicants,id',
            'status' => 'required|in:scheduled_interview,in_review,selected,not_selected',
        ]);

        $applicant = $this->ownedApplicantQuery()
            ->where('id', $data['id'])
            ->firstOrFail();

        $applicant->status = $data['status'];
        $applicant->save();

        return response()->json(['success' => true]);
    }

   

    

}
