<?php

namespace App\Livewire\Applicants;

use App\Mail\StatusChanged;
use App\Models\Applicant;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class PipelineBoardLivewire extends Component
{
    public ?int $focusApplicantId = null;
    public string $search = '';
    public string $locationSearch = '';
    public string $selectedApplicantId = '';

    protected $queryString = [
        'focusApplicantId' => ['as' => 'focus_applicant', 'except' => null],
        'search'           => ['except' => ''],
        'locationSearch'   => ['as' => 'location', 'except' => ''],
    ];

    public function mount(): void
    {
        if ($this->focusApplicantId !== null) {
            $this->focusApplicantId = (int) $this->focusApplicantId;
        }

        if ($this->focusApplicantId) {
            $this->selectedApplicantId = (string) $this->focusApplicantId;
        }
    }

    public function updatedSearch(): void
    {
        $this->focusApplicantId = null;
        $this->selectedApplicantId = '';
    }

    public function updatedLocationSearch(): void
    {
        $this->focusApplicantId = null;
        $this->selectedApplicantId = '';
    }

    protected function ownedApplicantQuery()
    {
        return Applicant::query()->visibleToRecruiter()->with('job:id,title,user_id');
    }

    public function updateStatus(int $id, string $status): void
    {
        if (! in_array($status, ['scheduled_interview', 'in_review', 'selected', 'not_selected'], true)) {
            abort(422);
        }

        $applicant = $this->ownedApplicantQuery()
            ->where('id', $id)
            ->firstOrFail();

        $applicant->status = $status;
        $applicant->save();

        try {
            if ($applicant->contact_email) {
                $applicant->loadMissing('job');
                Mail::to($applicant->contact_email)->queue(new StatusChanged($applicant, $status));
            }
        } catch (\Throwable) {}

        // Drag/drop already moved the card in the browser.
        $this->skipRender();
    }

    public function updatedSelectedApplicantId($value): void
    {
        $selectedId = (int) $value;
        $this->focusApplicantId = $selectedId > 0 ? $selectedId : null;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->locationSearch = '';
        $this->focusApplicantId = null;
        $this->selectedApplicantId = '';
    }

    public function filterByApplicantUser(string $email): void
    {
        $this->search = $email;
        $this->focusApplicantId = null;
        $this->selectedApplicantId = '';
    }

    protected function normalizedStatus(?string $status): string
    {
        if (in_array($status, [null, '', 'scheduled_interview'], true)) {
            return 'scheduled_interview';
        }

        if (in_array($status, ['not_selected', 'rejected'], true)) {
            return 'not_selected';
        }

        return (string) $status;
    }

    protected function statusLabel(?string $status): string
    {
        return match ($this->normalizedStatus($status)) {
            'in_review' => 'In Review',
            'selected' => 'Selected',
            'not_selected' => 'Not Selected',
            default => 'Interview Scheduled',
        };
    }

    protected function boardData(): array
    {
        $search         = trim($this->search);
        $locationSearch = trim($this->locationSearch);
        $focusId        = $this->focusApplicantId;
        $showBoard      = $search !== '' || $locationSearch !== '' || $focusId !== null;

        // Lightweight dropdown — only columns needed for the <select>, capped at 200
        $dropdownApplicants = $this->ownedApplicantQuery()
            ->select(['id', 'full_name', 'status', 'job_id', 'user_id'])
            ->latest()
            ->limit(200)
            ->get();

        $totalApplicantsCount = $this->ownedApplicantQuery()->count();

        $applicantOptions = $dropdownApplicants
            ->map(fn ($a) => [
                'id'     => $a->id,
                'label'  => trim($a->full_name.' - '.($a->job->title ?? 'N/A')),
                'status' => $this->normalizedStatus($a->status),
            ])
            ->values();

        $applicantCountByUser = $dropdownApplicants->groupBy('user_id')->map->count();

        if (! $showBoard) {
            return [
                'showBoard'                   => false,
                'focusApplicantId'            => null,
                'focusedApplicant'            => null,
                'focusedApplicantStatusLabel' => null,
                'applicantOptions'            => $applicantOptions,
                'filteredApplicantsCount'     => 0,
                'totalApplicantsCount'        => $totalApplicantsCount,
                'scheduledApplicants'         => collect(),
                'inReviewApplicants'          => collect(),
                'selectedApplicants'          => collect(),
                'notSelectedApplicants'       => collect(),
                'applicantCountByUser'        => $applicantCountByUser,
            ];
        }

        // Board: filter at DB level, cap at 200 rows
        $boardQuery = $this->ownedApplicantQuery()->latest();

        if ($focusId) {
            $boardQuery->where('id', $focusId);
        } else {
            if ($search !== '') {
                $boardQuery->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', '%'.$search.'%')
                      ->orWhere('contact_email', 'like', '%'.$search.'%')
                      ->orWhereHas('job', fn ($jq) => $jq->where('title', 'like', '%'.$search.'%'));
                });
            }

            if ($locationSearch !== '') {
                $boardQuery->where('location', 'like', '%'.$locationSearch.'%');
            }
        }

        $filteredApplicants = $boardQuery->limit(200)->get()->values();

        $focusedApplicant = null;
        if ($focusId) {
            $focusedApplicant = $filteredApplicants->firstWhere('id', $focusId);
            if (! $focusedApplicant) {
                $this->focusApplicantId = null;
                $this->selectedApplicantId = '';
            } else {
                $this->selectedApplicantId = (string) $focusedApplicant->id;
            }
        }

        $scheduledApplicants = $filteredApplicants
            ->filter(fn ($a) => in_array($a->status, [null, '', 'scheduled_interview'], true))
            ->values();

        $inReviewApplicants    = $filteredApplicants->where('status', 'in_review')->values();
        $selectedApplicants    = $filteredApplicants->where('status', 'selected')->values();
        $notSelectedApplicants = $filteredApplicants
            ->filter(fn ($a) => in_array($a->status, ['not_selected', 'rejected'], true))
            ->values();

        return [
            'showBoard'                   => true,
            'focusApplicantId'            => $this->focusApplicantId,
            'focusedApplicant'            => $focusedApplicant,
            'focusedApplicantStatusLabel' => $focusedApplicant ? $this->statusLabel($focusedApplicant->status) : null,
            'applicantOptions'            => $applicantOptions,
            'filteredApplicantsCount'     => $filteredApplicants->count(),
            'totalApplicantsCount'        => $totalApplicantsCount,
            'scheduledApplicants'         => $scheduledApplicants,
            'inReviewApplicants'          => $inReviewApplicants,
            'selectedApplicants'          => $selectedApplicants,
            'notSelectedApplicants'       => $notSelectedApplicants,
            'applicantCountByUser'        => $applicantCountByUser,
        ];
    }

    public function render()
    {
        return view('livewire.applicants.pipeline-board-livewire', $this->boardData());
    }
}
