<x-layout>
    @php
        $job = $applicant->job;

        // Skills match score
        $requiredSkills  = collect(explode(',', $job?->tags ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
        $applicantSkills = collect(explode(',', $applicant->skills ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
        $matchedSkills   = $requiredSkills->filter(fn($s) => $applicantSkills->contains(fn($a) => str_contains($a, $s) || str_contains($s, $a)));
        $missingSkills   = $requiredSkills->diff($matchedSkills);
        $skillMatchPct   = $requiredSkills->count() > 0 ? round(($matchedSkills->count() / $requiredSkills->count()) * 100) : null;

        $activityUrl = route('applicants.activity.livewire', [
            'job_id' => $applicant->job_id,
            'candidate_email' => $applicant->contact_email,
            'candidate_name' => $applicant->full_name,
            'application_id' => $applicant->id,
        ]);
        $pipelineUrl = route('applicants.pipeline.livewire', ['focus_applicant' => $applicant->id]);
        $summaryCards = [
            ['label' => 'Current CTC', 'value' => is_null($applicant->ctc_lpa) ? 'N/A' : number_format((float) $applicant->ctc_lpa, 2).' LPA', 'icon' => 'currency-rupee'],
            ['label' => 'Expected', 'value' => is_null($applicant->expected_salary_lpa) ? 'N/A' : number_format((float) $applicant->expected_salary_lpa, 2).' LPA', 'icon' => 'trending-up'],
            ['label' => 'Experience', 'value' => is_null($applicant->relevant_experience) ? 'N/A' : number_format((float) $applicant->relevant_experience, 1).' yrs', 'icon' => 'briefcase'],
            ['label' => 'Notice Period', 'value' => $applicant->notice_period ?: 'N/A', 'icon' => 'clock'],
        ];
    @endphp

    <style>
        .applicant-wrap { font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif; }
        @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap');

        .ap-card { background: #fff; border: 1px solid #e8eaf0; border-radius: 14px; }
        .ap-card-header { padding: 28px 28px 24px; border-bottom: 1px solid #f0f2f7; }
        .ap-stat-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .ap-avatar { width: 56px; height: 56px; border-radius: 14px; background: linear-gradient(135deg, #1e3a8a 0%, #3b5fc0 100%); display: flex; align-items: center; justify-content: center; font-size: 1.35rem; font-weight: 700; color: #fff; flex-shrink: 0; letter-spacing: -0.5px; }
        .ap-badge { display: inline-flex; align-items: center; border-radius: 8px; padding: 5px 12px; font-size: 0.78rem; font-weight: 600; letter-spacing: 0.02em; }
        .ap-btn-primary { background: #1d4ed8; color: #fff; border-radius: 9px; padding: 8px 18px; font-size: 0.82rem; font-weight: 600; text-decoration: none; transition: background 0.15s; display: inline-flex; align-items: center; gap: 6px; }
        .ap-btn-primary:hover { background: #1e40af; }
        .ap-btn-secondary { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; border-radius: 9px; padding: 8px 18px; font-size: 0.82rem; font-weight: 600; text-decoration: none; transition: background 0.15s; display: inline-flex; align-items: center; gap: 6px; }
        .ap-btn-secondary:hover { background: #e0e7ff; }
        .ap-btn-ghost { background: #f8fafc; color: #374151; border: 1px solid #e5e7eb; border-radius: 9px; padding: 8px 18px; font-size: 0.82rem; font-weight: 600; text-decoration: none; transition: background 0.15s; display: inline-flex; align-items: center; gap: 6px; }
        .ap-btn-ghost:hover { background: #f1f5f9; }
        .ap-breadcrumb a { color: #4b6bfb; font-size: 0.8rem; font-weight: 500; text-decoration: none; }
        .ap-breadcrumb a:hover { text-decoration: underline; }
        .ap-breadcrumb span { color: #cbd5e1; font-size: 0.8rem; margin: 0 5px; }
        .ap-dl dt { font-size: 0.75rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }
        .ap-dl dd { font-size: 0.9rem; color: #1e293b; margin-top: 2px; word-break: break-word; }
        .ap-section-title { font-size: 0.95rem; font-weight: 600; color: #0f172a; }
        .ap-activity-card { border: 1px solid #e8eaf0; border-radius: 12px; padding: 18px; position: relative; background: #fff; transition: border-color 0.15s; }
        .ap-activity-card:hover { border-color: #c7d2fe; }
        .ap-activity-dot { width: 8px; height: 8px; border-radius: 50%; background: #6366f1; flex-shrink: 0; margin-top: 6px; }
        .ap-reply { background: #f8fafc; border-radius: 8px; padding: 10px 14px; border: 1px solid #f1f5f9; }
        .ap-note-box { background: #f8fafc; border-radius: 10px; padding: 18px; border: 1px solid #f1f5f9; }
        .ap-empty { border: 1.5px dashed #e2e8f0; border-radius: 10px; padding: 20px; text-align: center; }
        .ap-stat-card { background: #f8fafc; border-radius: 12px; padding: 18px 20px; }
        .ap-logo-box { width: 52px; height: 52px; border-radius: 10px; border: 1px solid #e8eaf0; object-fit: contain; background: #fff; padding: 4px; flex-shrink: 0; }
    </style>

    <section class="applicant-wrap mx-auto max-w-7xl space-y-6" style="padding: 8px 0 40px;">

        {{-- Top Header Card --}}
        <div class="ap-card">
            <div class="ap-card-header">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">

                    <div class="min-w-0">
                        {{-- Breadcrumb --}}
                        <div class="ap-breadcrumb mb-4 flex flex-wrap items-center">
                            <a href="{{ route('dashboard.recruitment') }}">Applicants</a>
                            <span>/</span>
                            <a href="{{ $pipelineUrl }}">Pipeline</a>
                            <span>/</span>
                            <a href="{{ $activityUrl }}">Activity</a>
                        </div>

                        {{-- Identity --}}
                        <div class="flex items-start gap-4">
                            <div class="ap-avatar">
                                {{ Str::upper(Str::substr($applicant->full_name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <h1 class="break-words text-2xl font-bold text-slate-950" style="letter-spacing: -0.4px; line-height: 1.2;">
                                    {{ $applicant->full_name }}
                                </h1>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $applicant->contact_email }}{{ $applicant->contact_phone ? ' | Phone:  '.$applicant->contact_phone : '' }}
                                </p>
                                <p class="mt-1.5 text-sm text-slate-600">
                                    Applied for
                                    <span class="font-semibold text-slate-900">{{ $job->title ?? 'N/A' }}</span>
                                    &nbsp;at&nbsp;
                                    <span class="font-semibold text-slate-900">{{ $job->company_name ?? 'N/A' }}</span>
                                </p>
                            </div>
                        </div>




                        
                    </div>

                    {{-- Action buttons + status --}}
                    <div class="flex flex-wrap items-center gap-2 lg:justify-end lg:items-start lg:pt-1">
                        <span class="ap-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        @if($resumeUrl)
                            <a href="{{ $resumeUrl }}" target="_blank" class="ap-btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                Resume
                            </a>
                        @endif
                        <a href="{{ $activityUrl }}" class="ap-btn-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                            Activity Board
                        </a>
                    </div>

<!-- New Share/Email Button Section -->
{{-- The Problem now with this vue is that route is only for senior recruiter and when I email the link its not opening for other recruiters
 --}}
<div class="mt-4 flex gap-3">
    <!-- Email Candidate Button -->
    <a href="mailto:?to=&body=Hi, I found this candidate: {{ url('/applicants/' . Str::slug($applicant->full_name) . '-' . $applicant->id . '/detail') }}" 
       class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        </svg>
        Email Other Recruiter
    </a>

    <!-- Optional: Share Link Button -->
    <a href="{{ url('/applicants/' . $applicant->id) }}" 
       target="_blank" 
       class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded-md hover:bg-gray-700 transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
        </svg>
        Share
    </a>
</div>
<!-- End New Share/Email Button Section -->




                </div>
            </div>

            {{-- Stats row --}}
            <div class="grid grid-cols-2 divide-x divide-y divide-slate-100 lg:grid-cols-4 lg:divide-y-0">
                @foreach($summaryCards as $card)
                    <div class="ap-stat-card" style="border-radius: 0; border: none; background: #fff;">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
                        <p class="mt-1.5 text-2xl font-bold text-slate-950" style="letter-spacing: -0.5px;">{{ $card['value'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Two-column body --}}
        <div class="grid gap-6 lg:grid-cols-[minmax(18rem,0.85fr)_minmax(0,1.4fr)]">

            {{-- LEFT: sidebar --}}
            <aside class="space-y-5">

                {{-- Candidate Details --}}
                <div class="ap-card" style="padding: 22px 24px;">
                    <h2 class="ap-section-title mb-5 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        Candidate Details
                    </h2>
                    <dl class="ap-dl space-y-4">
                        <div>
                            <dt>Email</dt>
                            <dd>{{ $applicant->contact_email }}</dd>
                        </div>
                        <div>
                            <dt>Phone</dt>
                            <dd>{{ $applicant->contact_phone ?: 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt>Location</dt>
                            <dd>{{ $applicant->location ?: 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt>Applied On</dt>
                            <dd>{{ optional($applicant->created_at)->format('jS M Y, h:i A') }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Job Snapshot --}}
                <div class="ap-card" style="padding: 22px 24px;">
                    <h2 class="ap-section-title mb-5 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
                        Job Snapshot
                    </h2>
                    <div class="flex items-start gap-4">
                        @if($job?->company_logo_url)
                            <img src="{{ $job->company_logo_url }}" alt="{{ $job->company_name }}" class="ap-logo-box">
                        @endif
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-950 text-sm">{{ $job->title ?? 'N/A' }}</p>
                            <p class="text-sm text-slate-600 mt-0.5">{{ $job->company_name ?? 'N/A' }}</p>
                            <p class="text-xs text-slate-400 mt-1">
                                {{ $job->city ?? '' }}{{ ($job?->city && $job?->state) ? ', ' : '' }}{{ $job->state ?? '' }}
                            </p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @if($job?->job_type)
                                    <span class="ap-badge" style="background:#f0f9ff; color:#0369a1; border:1px solid #bae6fd; font-size:0.7rem; padding:3px 9px;">{{ $job->job_type }}</span>
                                @endif
                                @if($job)
                                    <span class="ap-badge" style="background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; font-size:0.7rem; padding:3px 9px;">{{ $job->remote ? 'Remote' : 'On-site' }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @if($job)
                        <div class="mt-5 pt-4 border-t border-slate-100">
                            <a href="{{ route('jobs.show', $job) }}" class="ap-btn-ghost" style="width: 100%; justify-content: center;">
                                View Full Job Posting
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            </a>
                        </div>
                    @endif
                </div>

                {{-- Skills Match --}}
                <div class="ap-card" style="padding: 22px 24px;">
                    <h2 class="ap-section-title mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>
                        Skills Match
                    </h2>

                    @if($requiredSkills->count() > 0)
                        <div class="mb-3 flex items-center justify-between">
                            <span class="text-2xl font-bold {{ $skillMatchPct >= 75 ? 'text-green-600' : ($skillMatchPct >= 40 ? 'text-amber-500' : 'text-red-500') }}">
                                {{ $skillMatchPct }}%
                            </span>
                            <span class="text-xs text-slate-500">{{ $matchedSkills->count() }} of {{ $requiredSkills->count() }} required skills</span>
                        </div>
                        <div class="mb-4 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $skillMatchPct >= 75 ? 'bg-green-500' : ($skillMatchPct >= 40 ? 'bg-amber-400' : 'bg-red-400') }}" style="width: {{ $skillMatchPct }}%;"></div>
                        </div>
                    @else
                        <p class="mb-3 rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-500">
                            No required skills defined for this job posting.
                        </p>
                    @endif

                    @if($matchedSkills->count() > 0)
                        <div class="mb-3">
                            <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400">Matched</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($matchedSkills as $skill)
                                    <span class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        ✓ {{ ucfirst($skill) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($missingSkills->count() > 0)
                        <div class="mt-2">
                            <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400">Missing</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($missingSkills as $skill)
                                    <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-600">
                                        ✗ {{ ucfirst($skill) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($applicantSkills->count() > 0 && $requiredSkills->count() === 0)
                        <div class="mt-2">
                            <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400">Applicant Skills</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($applicantSkills as $skill)
                                    <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                                        {{ ucfirst($skill) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @elseif($applicantSkills->isEmpty())
                        <div class="ap-empty mt-2">
                            <p class="text-xs text-slate-400">Applicant has not listed any skills yet.</p>
                        </div>
                    @endif
                </div>

            </aside>

            {{-- RIGHT: main content --}}
            <div class="space-y-5">

                {{-- Application Notes --}}
                <div class="ap-card" style="padding: 22px 24px;">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-5">
                        <h2 class="ap-section-title flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Applicant Message
                        </h2>
                        <a href="{{ $pipelineUrl }}" class="text-xs font-semibold text-indigo-600 hover:underline flex items-center gap-1">
                            Open in Pipeline
                            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    </div>
                    @if($applicant->message)
                        <div class="ap-note-box">
                            <p class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ $applicant->message }}</p>
                        </div>
                    @else
                        <div class="ap-empty">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 8px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            <p class="text-sm text-slate-400">No cover letter or message was submitted.</p>
                        </div>
                    @endif
                </div>

                {{-- Activity Timeline --}}
                <div class="ap-card" style="padding: 22px 24px;">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-5">
                        <div>
                            <h2 class="ap-section-title flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                Activity Timeline
                            </h2>
                            <p class="mt-0.5 text-xs text-slate-400 font-medium">
                                {{ $applicant->activities->count() }} recorded {{ Str::plural('activity', $applicant->activities->count()) }}
                            </p>
                        </div>
                        <a href="{{ $activityUrl }}" class="ap-btn-secondary" style="font-size: 0.78rem; padding: 7px 14px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Add Activity
                        </a>
                    </div>

                    <div class="space-y-3">
                        @forelse($applicant->activities as $activity)
                            <article class="ap-activity-card">
                                <div class="flex items-start gap-3">
                                    <div class="ap-activity-dot"></div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                            <div class="min-w-0">
                                                <h3 class="text-sm font-semibold text-slate-900">{{ $activity->title }}</h3>
                                                <p class="text-xs text-slate-400 mt-0.5">By {{ $activity->owner->name ?? 'N/A' }}</p>
                                            </div>
                                            <time class="shrink-0 text-xs text-slate-400 font-medium bg-slate-50 border border-slate-100 rounded-md px-2 py-1">
                                                {{ optional($activity->activity_at)->format('jS M Y, h:i A') }}
                                            </time>
                                        </div>

                                        @if($activity->notes)
                                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $activity->notes }}</p>
                                        @endif

                                        @if($activity->replies->isNotEmpty())
                                            <div class="mt-4 space-y-2 border-t border-slate-100 pt-3">
                                                @foreach($activity->replies as $reply)
                                                    <div class="ap-reply">
                                                        <p class="text-sm text-slate-700">{{ $reply->message }}</p>
                                                        <p class="mt-1 text-xs text-slate-400">
                                                            {{ $reply->owner->name ?? 'N/A' }}
                                                            &nbsp;·&nbsp;
                                                            {{ optional($reply->created_at)->format('jS M Y, h:i A') }}
                                                        </p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="ap-empty">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 8px;"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                <p class="text-sm text-slate-400">No activity has been recorded for this applicant yet.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>

    </section>
</x-layout>