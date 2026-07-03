<?php

namespace App\Livewire\Applicants;

use App\Mail\InterviewCancelled;
use App\Mail\InterviewScheduled;
use App\Models\Activity;
use App\Models\ActivityReply;
use App\Models\Applicant;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class ActivityBoardLivewire extends Component
{
    use WithPagination;

    public ?int $selectedJobId = null;
    public string $selectedCandidateName = '';
    public string $selectedCandidateEmail = '';
    public ?int $selectedApplicationId = null;

    public bool $showAddForm = false;
    public string $activityTitle = '';
    public string $activityNotes = '';

    public bool $showInterviewForm = false;
    public string $interviewDate = '';
    public string $interviewTime = '';
    public string $meetingLink = '';

    public ?int $editingActivityId = null;
    public string $editActivityTitle = '';
    public string $editActivityNotes = '';
    public array $replyDrafts = [];
    public array $showReplyForms = [];
    public ?int $editingReplyId = null;
    public string $editReplyMessage = '';
    public int $activitiesPerPage = 20;

    protected string $paginationTheme = 'tailwind';

    protected $queryString = [
        'selectedJobId' => ['as' => 'job_id', 'except' => null],
        'selectedCandidateName' => ['as' => 'candidate_name', 'except' => ''],
        'selectedCandidateEmail' => ['as' => 'candidate_email', 'except' => ''],
        'selectedApplicationId' => ['as' => 'application_id', 'except' => null],
    ];

    public function mount(): void
    {
        $this->selectedCandidateName = trim($this->selectedCandidateName);
        $this->selectedCandidateEmail = $this->normalizeCandidateEmail($this->selectedCandidateEmail);

        if ($this->selectedJobId !== null) {
            $this->selectedJobId = (int) $this->selectedJobId;
        }

        if ($this->selectedApplicationId !== null) {
            $this->selectedApplicationId = (int) $this->selectedApplicationId;
        }
    }

    protected function ownedApplicantQuery()
    {
        return Applicant::query()->visibleToRecruiter()->with('job:id,title,user_id');
    }

    public function updatedSelectedJobId($value): void
    {
        $this->selectedJobId = $value === '' || $value === null ? null : (int) $value;
        $this->selectedCandidateEmail = '';
        $this->selectedApplicationId = null;
        $this->resetPage('activitiesPage');
    }

    public function updatedSelectedCandidateName(): void
    {
        $this->selectedCandidateName = trim($this->selectedCandidateName);
        $this->selectedCandidateEmail = '';
        $this->selectedApplicationId = null;
        $this->resetPage('activitiesPage');
    }

    public function updatedSelectedCandidateEmail($value): void
    {
        $this->selectedCandidateEmail = $this->normalizeCandidateEmail((string) $value);
        $this->selectedApplicationId = null;
        $this->resetPage('activitiesPage');
    }

    public function selectApplication(int $applicationId): void
    {
        $this->selectedApplicationId = $applicationId;
        $this->cancelEditActivity();
        $this->resetPage('activitiesPage');
        $this->showInterviewForm = false;
        $this->interviewDate = '';
        $this->interviewTime = '';
        $this->meetingLink = '';
    }

    public function toggleAddForm(): void
    {
        $this->showAddForm = ! $this->showAddForm;
    }

    public function cancelAddActivity(): void
    {
        $this->showAddForm = false;
        $this->activityTitle = '';
        $this->activityNotes = '';
        $this->resetValidation();
    }

    public function addActivity(): void
    {
        $data = $this->validate([
            'activityTitle' => 'required|string|max:255',
            'activityNotes' => 'nullable|string|max:3000',
        ]);

        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);

        Activity::create([
            'applicant_id' => $applicant->id,
            'job_id' => $applicant->job_id,
            'user_id' => $applicant->user_id,
            'owner_id' => auth()->id(),
            'title' => $data['activityTitle'],
            'notes' => $data['activityNotes'] ?: null,
            'activity_at' => now(),
        ]);

        $this->cancelAddActivity();
        $this->resetPage('activitiesPage');
        session()->flash('success', 'Activity added successfully.');
    }

    public function startEditActivity(int $activityId): void
    {
        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $activity = $this->resolveOwnedActivity($applicant, $activityId);
        $this->ensureActivityOwnedByCurrentRecruiter($activity);

        $this->editingActivityId = $activity->id;
        $this->editActivityTitle = (string) $activity->title;
        $this->editActivityNotes = (string) ($activity->notes ?? '');
    }

    public function cancelEditActivity(): void
    {
        $this->editingActivityId = null;
        $this->editActivityTitle = '';
        $this->editActivityNotes = '';
        $this->resetValidation();
    }

    public function startEditReply(int $replyId): void
    {
        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $reply = $this->resolveOwnedReply($applicant, $replyId);
        $this->ensureReplyOwnedByCurrentRecruiter($reply);

        $this->editingReplyId = $reply->id;
        $this->editReplyMessage = (string) $reply->message;
    }

    public function cancelEditReply(): void
    {
        $this->editingReplyId = null;
        $this->editReplyMessage = '';
        $this->resetValidation('editReplyMessage');
    }

    public function saveEditReply(): void
    {
        $data = $this->validate([
            'editReplyMessage' => 'required|string|max:2000',
        ]);

        if (! $this->editingReplyId) {
            abort(404);
        }

        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $reply = $this->resolveOwnedReply($applicant, $this->editingReplyId);
        $this->ensureReplyOwnedByCurrentRecruiter($reply);

        $reply->message = trim((string) $data['editReplyMessage']);
        $reply->save();

        $this->cancelEditReply();
        session()->flash('success', 'Reply updated successfully.');
    }

    public function saveEditActivity(): void
    {
        $data = $this->validate([
            'editActivityTitle' => 'required|string|max:255',
            'editActivityNotes' => 'nullable|string|max:3000',
        ]);

        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);

        if (! $this->editingActivityId) {
            abort(404);
        }

        $activity = $this->resolveOwnedActivity($applicant, $this->editingActivityId);
        $this->ensureActivityOwnedByCurrentRecruiter($activity);

        $activity->title = $data['editActivityTitle'];
        $activity->notes = $data['editActivityNotes'] ?: null;
        $activity->save();

        $this->cancelEditActivity();
        session()->flash('success', 'Activity updated successfully.');
    }

    public function toggleReplyForm(int $activityId): void
    {
        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $this->resolveOwnedActivity($applicant, $activityId);

        $isOpen = (bool) ($this->showReplyForms[$activityId] ?? false);
        $this->showReplyForms[$activityId] = ! $isOpen;

        if ($isOpen) {
            unset($this->replyDrafts[$activityId]);
            $this->resetValidation('replyDrafts.'.$activityId);
        }
    }

    public function addReply(int $activityId): void
    {
        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $activity = $this->resolveOwnedActivity($applicant, $activityId);

        $validated = $this->validate([
            'replyDrafts.'.$activityId => 'required|string|max:2000',
        ]);

        ActivityReply::create([
            'activity_id' => $activity->id,
            'owner_id' => auth()->id(),
            'message' => trim((string) data_get($validated, 'replyDrafts.'.$activityId)),
        ]);

        unset($this->replyDrafts[$activityId]);
        $this->showReplyForms[$activityId] = false;
        $this->resetValidation('replyDrafts.'.$activityId);

        session()->flash('success', 'Reply added successfully.');
    }

    public function deleteActivity(int $activityId): void
    {
        $activity = Activity::query()
            ->where('id', $activityId)
            ->whereHas('applicant', function ($query) {
                $this->applyApplicantVisibilityScope($query);
            })
            ->firstOrFail();

        $this->ensureActivityOwnedByCurrentRecruiter($activity);

        $activity->delete();

        if ($this->editingActivityId === $activityId) {
            $this->cancelEditActivity();
        }

        $this->resetPage('activitiesPage');
        session()->flash('success', 'Activity entry deleted successfully.');
    }

    public function deleteApplication(): void
    {
        if (! auth()->user()?->hasRole('Senior Recruiter')) {
            abort(403, 'Only Senior Recruiter can delete applications from Activity page.');
        }

        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $candidateEmail = $this->normalizeCandidateEmail($applicant->contact_email);

        $resumeDisk = $applicant->resumeDisk();
        if ($resumeDisk !== null) {
            Storage::disk($resumeDisk)->delete($applicant->resume_path);
        }

        $deletedId = $applicant->id;
        $applicant->delete();

        if ($this->selectedApplicationId === $deletedId) {
            $this->selectedApplicationId = null;
        }

        $this->selectedCandidateEmail = $candidateEmail;
        $this->cancelAddActivity();
        $this->cancelEditActivity();
        $this->resetPage('activitiesPage');

        session()->flash('success', 'Application deleted successfully.');
    }

    protected function buildBoardData(): array
    {
        $selectedJobId = (int) ($this->selectedJobId ?? 0);
        $selectedApplicationId = (int) ($this->selectedApplicationId ?? 0);
        $selectedCandidateEmail = $this->normalizeCandidateEmail($this->selectedCandidateEmail);
        $selectedCandidateName = trim($this->selectedCandidateName);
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
                $query->whereRaw('LOWER(contact_email) = ?', [$selectedCandidateEmail]);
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
            $selectedApplicationId = (int) $selectedApplicant->id;
        }

        if ($this->selectedCandidateEmail !== $selectedCandidateEmail) {
            $this->selectedCandidateEmail = $selectedCandidateEmail;
        }

        if (($this->selectedApplicationId ?? 0) !== $selectedApplicationId) {
            $this->selectedApplicationId = $selectedApplicationId > 0 ? $selectedApplicationId : null;
        }

        $activitiesForSelectedApplication = $this->paginateCollection(collect(), $this->activitiesPerPage, 'activitiesPage');
        $latestActivity = null;
        $timeToNextActivity = null;
        $totalProcessTime = null;

        if ($selectedApplicant) {
            $allActivitiesForSelectedApplication = Activity::with([
                'owner:id,name',
                'replies.owner:id,name',
            ])
                ->where('applicant_id', $selectedApplicant->id)
                ->orderBy('activity_at')
                ->orderBy('created_at')
                ->get()
                ->values();

            $appliedAt = Carbon::parse($selectedApplicant->created_at);
            $previousAt = $appliedAt->copy();

            $allActivitiesForSelectedApplication = $allActivitiesForSelectedApplication->map(function ($activity) use ($appliedAt, &$previousAt) {
                $resolvedAt = $this->resolvedActivityAt($activity, $appliedAt);
                $activity->activity_at = $resolvedAt;
                $activity->duration_from_applied = $this->formatDuration($appliedAt, $resolvedAt);
                $activity->duration_from_previous = $this->formatDuration($previousAt, $resolvedAt);
                $previousAt = $resolvedAt->copy();

                return $activity;
            })->sortBy('activity_at')->values();

            $latestActivity = $allActivitiesForSelectedApplication->last();
            $firstActivity = $allActivitiesForSelectedApplication->first();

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
            $statusUpdatedAt = Carbon::parse($selectedApplicant->updated_at);

            if (in_array($selectedApplicant->status, ['selected', 'not_selected', 'rejected'], true)) {
                if ($latestActivity) {
                    $processEndAt = $latestActivity->activity_at->gt($statusUpdatedAt)
                        ? $latestActivity->activity_at
                        : $statusUpdatedAt;
                } else {
                    $processEndAt = now();
                }
            } else {
                $processEndAt = $latestActivity ? $latestActivity->activity_at : now();
            }

            $totalProcessTime = $this->formatDuration($appliedAt, $processEndAt);

            $activitiesForSelectedApplication = $this->paginateCollection(
                $allActivitiesForSelectedApplication->sortByDesc('activity_at')->values(),
                $this->activitiesPerPage,
                'activitiesPage'
            );
        }

        $selectedCandidate = $selectedApplicant
            ? (object) [
                'name' => $selectedApplicant->full_name,
                'email' => $selectedApplicant->contact_email,
                'phone' => $selectedApplicant->contact_phone,
            ]
            : null;

        return [
            'jobOptions' => $jobOptions,
            'candidateSummaries' => $candidateSummaries,
            'applicationsForCandidate' => $applicationsForCandidate,
            'selectedApplicant' => $selectedApplicant,
            'selectedCandidate' => $selectedCandidate,
            'activitiesForSelectedApplication' => $activitiesForSelectedApplication,
            'latestActivity' => $latestActivity,
            'timeToNextActivity' => $timeToNextActivity,
            'totalProcessTime' => $totalProcessTime,
        ];
    }

    protected function paginateCollection($items, int $perPage = 20, string $pageName = 'page'): LengthAwarePaginator
    {
        $collection = collect($items)->values();
        $total = $collection->count();
        $page = max(1, (int) $this->getPage($pageName));

        if ($total > 0) {
            $lastPage = (int) ceil($total / $perPage);
            if ($page > $lastPage) {
                $page = $lastPage;
                $this->setPage($page, $pageName);
            }
        }

        return new LengthAwarePaginator(
            $collection->forPage($page, $perPage)->values(),
            $total,
            $perPage,
            $page,
            ['pageName' => $pageName]
        );
    }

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

    protected function resolveOwnedApplicant(?int $id): Applicant
    {
        if (! $id) {
            abort(404);
        }

        return $this->ownedApplicantQuery()
            ->where('id', $id)
            ->firstOrFail();
    }

    protected function resolveOwnedActivity(Applicant $applicant, int $activityId): Activity
    {
        $activity = Activity::where('id', $activityId)->firstOrFail();

        if ((int) $activity->applicant_id !== (int) $applicant->id) {
            abort(404);
        }

        return $activity;
    }

    protected function resolveOwnedReply(Applicant $applicant, int $replyId): ActivityReply
    {
        $reply = ActivityReply::with('activity')->where('id', $replyId)->firstOrFail();

        if (! $reply->activity || (int) $reply->activity->applicant_id !== (int) $applicant->id) {
            abort(404);
        }

        return $reply;
    }

    protected function ensureActivityOwnedByCurrentRecruiter(Activity $activity): void
    {
        if ((int) $activity->owner_id !== (int) auth()->id()) {
            abort(403, 'Only the recruiter who wrote this activity can modify it.');
        }
    }

    protected function ensureReplyOwnedByCurrentRecruiter(ActivityReply $reply): void
    {
        if ((int) $reply->owner_id !== (int) auth()->id()) {
            abort(403, 'Only the recruiter who wrote this reply can modify it.');
        }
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

    public function openInterviewForm(): void
    {
        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);

        if ($applicant->interview_scheduled_at) {
            $this->interviewDate = $applicant->interview_scheduled_at->format('Y-m-d');
            $this->interviewTime = $applicant->interview_scheduled_at->format('H:i');
        } else {
            $this->interviewDate = now()->format('Y-m-d');
            $this->interviewTime = '10:00';
        }

        $this->meetingLink = $applicant->meeting_link ?? '';
        $this->showInterviewForm = true;
    }

    public function saveInterviewDateTime(): void
    {
        $this->validate([
            'interviewDate' => 'required|date',
            'interviewTime' => 'required|date_format:H:i',
            'meetingLink'   => 'nullable|url|max:2048',
        ]);

        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $scheduledAt = Carbon::parse($this->interviewDate . ' ' . $this->interviewTime);

        $applicant->interview_scheduled_at = $scheduledAt;
        $applicant->meeting_link = $this->meetingLink ?: null;
        $applicant->save();

        try {
            if ($applicant->contact_email) {
                $applicant->loadMissing('job');
                Mail::to($applicant->contact_email)->send(new InterviewScheduled($applicant, $scheduledAt));
            }
        } catch (\Throwable) {}

        $this->showInterviewForm = false;
        session()->flash('success', 'Interview scheduled and confirmation email sent to ' . $applicant->contact_email . '.');
    }

    public function clearInterviewDateTime(): void
    {
        $applicant = $this->resolveOwnedApplicant($this->selectedApplicationId);
        $applicant->loadMissing('job');

        $previousScheduledAt = $applicant->interview_scheduled_at
            ? Carbon::parse($applicant->interview_scheduled_at)
            : null;

        $applicant->interview_scheduled_at = null;
        $applicant->meeting_link = null;
        $applicant->save();

        try {
            if ($applicant->contact_email) {
                Mail::to($applicant->contact_email)->send(new InterviewCancelled($applicant, $previousScheduledAt));
            }
        } catch (\Throwable) {}

        $this->showInterviewForm = false;
        $this->interviewDate = '';
        $this->interviewTime = '';
        $this->meetingLink = '';
        session()->flash('success', 'Interview cancelled. A notification has been sent to ' . $applicant->contact_email . '.');
    }

    public function render()
    {
        return view('livewire.applicants.activity-board-livewire', $this->buildBoardData());
    }
}
