<?php

namespace App\Http\Controllers;

use App\DataTables\DashboardDataTable;
use App\DataTables\JobsDataTable;
use App\Models\Applicant;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    //@desc show all users job listings
    //@route get /dashboard
    public function dashboard()
    {
        $user = Auth::user();

        return view('dashboard.index', compact('user'));
    }

    //@desc show recruiter dashboard with applicants datatable and own jobs
    //@route get /dashboard/recruitment
    public function recruitment(Request $request, DashboardDataTable $dataTable)
    {
        // Get loggedin User
        $user = Auth::user();
        $search = trim((string) $request->query('search', ''));

        // Get the user listings and optionally filter applicants
        $jobs = Job::visibleTo($user)
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('applicants', function ($applicantQuery) use ($search) {
                    $applicantQuery->where('full_name', 'like', "%{$search}%")
                        ->orWhere('contact_email', 'like', "%{$search}%")
                        ->orWhere('contact_phone', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->with(['applicants' => function ($query) use ($search) {
                $query->when($search !== '', function ($applicantQuery) use ($search) {
                    $applicantQuery->where(function ($innerQuery) use ($search) {
                        $innerQuery->where('full_name', 'like', "%{$search}%")
                            ->orWhere('contact_email', 'like', "%{$search}%")
                            ->orWhere('contact_phone', 'like', "%{$search}%")
                            ->orWhere('message', 'like', "%{$search}%")
                            ->orWhere('location', 'like', "%{$search}%");
                    });
                });
            }])
            ->latest()
            ->paginate(5)
            ->withQueryString();


        // Optional job filter from sidebar click
        $filterJobId = $request->integer('job_id') ?: null;
        $filterJob   = null;
        if ($filterJobId) {
            $filterJob = Job::visibleTo($user)->find($filterJobId);
            $filterJobId = $filterJob?->id; // null if not visible to this user
        }

        $visibleJobIds = Job::visibleTo($user)->pluck('id');
        $statsJobIds   = $filterJobId ? collect([$filterJobId]) : $visibleJobIds;
        $allStatuses   = Applicant::whereIn('job_id', $statsJobIds)->pluck('status');
        $statusCounts  = $allStatuses->countBy(fn ($s) => match (true) {
            $s === 'in_review'                              => 'in_review',
            $s === 'selected'                               => 'selected',
            in_array($s, ['not_selected', 'rejected'])      => 'rejected',
            default                                         => 'scheduled',
        });
        $stats = [
            'total'     => $allStatuses->count(),
            'scheduled' => $statusCounts->get('scheduled', 0),
            'in_review' => $statusCounts->get('in_review', 0),
            'selected'  => $statusCounts->get('selected', 0),
            'rejected'  => $statusCounts->get('rejected', 0),
        ];

        return $dataTable->render('dashboard.recruitment', compact('user', 'jobs', 'search', 'stats', 'filterJobId', 'filterJob'));
    }

    public function datatable(DashboardDataTable $dataTable)
    {
        return $dataTable->ajax();
    }

    public function jobs(Request $request, JobsDataTable $dataTable): mixed
    {
        $user        = Auth::user();
        $baseQuery   = Job::visibleTo($user);
        $total       = (clone $baseQuery)->count();
        $hidden      = (clone $baseQuery)->where('is_hidden', true)->count();
        $active      = (clone $baseQuery)->where('is_hidden', false)
                           ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))->count();
        $expired     = (clone $baseQuery)->where('is_hidden', false)
                           ->whereNotNull('expires_at')->where('expires_at', '<', now())->count();

        return $dataTable->render('dashboard.jobs', compact('total', 'active', 'expired', 'hidden'));
    }

    public function jobsDatatable(JobsDataTable $dataTable): mixed
    {
        return $dataTable->ajax();
    }

    public function toggleJobVisibility(Job $job): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        abort_unless(Job::visibleTo($user)->where('id', $job->id)->exists(), 403);

        $job->update(['is_hidden' => ! $job->is_hidden]);

        $msg = $job->is_hidden
            ? 'Job post hidden from public listing.'
            : 'Job post is now visible to the public.';

        return redirect()->back()->with('success', $msg);
    }

    public function jobBulkDelete(Request $request): JsonResponse
    {
        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);
        $user    = Auth::user();
        $deleted = Job::visibleTo($user)->whereIn('id', $request->ids)->each(function (Job $job) {
            if ($job->company_logo) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($job->company_logo);
            }
            $job->delete();
        })->count();

        return response()->json(['deleted' => $deleted]);
    }

    public function trash(): \Illuminate\View\View
    {
        $user = auth()->user();

        $query = Applicant::onlyTrashed()->with('job:id,title');

        if (! $user->hasRole('Senior Recruiter')) {
            $query->whereHas('job', fn ($q) => $q->visibleTo($user));
        }

        $trashedApplicants = $query->latest('deleted_at')->paginate(20);
        $trashedCount      = $query->toBase()->getCountForPagination();

        return view('dashboard.trash', compact('trashedApplicants', 'trashedCount'));
    }

    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'status' => 'required|in:scheduled_interview,in_review,selected,not_selected',
        ]);

        $updated = Applicant::visibleToRecruiter()
            ->whereIn('id', $request->ids)
            ->whereNull('withdrawn_at')
            ->update(['status' => $request->status]);

        return response()->json(['updated' => $updated]);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $deleted = Applicant::visibleToRecruiter()
            ->whereIn('id', $request->ids)
            ->delete();

        return response()->json(['deleted' => $deleted]);
    }

    //@desc recruiter/senior recruiter landing dashboard
    //@route get /dashboard/recruiter
    public function recruiterDashboard()
    {
        $user = Auth::user();
        $isSeniorRecruiter = $user->hasRole('Senior Recruiter');

        $jobsQuery = Job::visibleTo($user);

        $applicantsQuery = Applicant::whereHas('job', fn ($q) => $q->visibleTo($user));

        $totalJobs = (clone $jobsQuery)->count();

        $applicantStats = (clone $applicantsQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END) as in_review,
                SUM(CASE WHEN status = 'scheduled_interview' THEN 1 ELSE 0 END) as scheduled,
                SUM(CASE WHEN status = 'selected' THEN 1 ELSE 0 END) as selected,
                SUM(CASE WHEN status IN ('not_selected', 'rejected') THEN 1 ELSE 0 END) as not_selected
            ")
            ->first();

        $totalApplicants = (int) ($applicantStats->total ?? 0);
        $inReview        = (int) ($applicantStats->in_review ?? 0);
        $scheduled       = (int) ($applicantStats->scheduled ?? 0);
        $selected        = (int) ($applicantStats->selected ?? 0);
        $notSelected     = (int) ($applicantStats->not_selected ?? 0);

        $funnel = [
            ['key' => 'applied',    'label' => 'Applied',    'count' => $totalApplicants, 'color' => '#3b82f6', 'bg' => '#eff6ff', 'border' => '#bfdbfe'],
            ['key' => 'in_review',  'label' => 'In Review',  'count' => $inReview,        'color' => '#f59e0b', 'bg' => '#fffbeb', 'border' => '#fde68a'],
            ['key' => 'interview',  'label' => 'Interview',  'count' => $scheduled,        'color' => '#8b5cf6', 'bg' => '#f5f3ff', 'border' => '#ddd6fe'],
            ['key' => 'selected',   'label' => 'Selected',   'count' => $selected,         'color' => '#10b981', 'bg' => '#ecfdf5', 'border' => '#a7f3d0'],
            ['key' => 'rejected',   'label' => 'Rejected',   'count' => $notSelected,      'color' => '#ef4444', 'bg' => '#fef2f2', 'border' => '#fecaca'],
        ];

        $recentApplicants = (clone $applicantsQuery)
            ->with('job')
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboard.recruiter', compact(
            'user',
            'isSeniorRecruiter',
            'totalJobs',
            'totalApplicants',
            'inReview',
            'scheduled',
            'selected',
            'notSelected',
            'funnel',
            'recentApplicants'
        ));
    }

}
