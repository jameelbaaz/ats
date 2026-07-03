<div class="mx-auto w-full max-w-[96rem] space-y-4 rounded-2xl border border-slate-200 bg-[#f5f7fb] p-4 sm:p-6">
    <form class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm font-semibold uppercase tracking-wide text-slate-600">Filters</p>
        </div>

        <div class="grid gap-3 lg:grid-cols-3">
            <div class="flex flex-col gap-1">
                <label for="lw_job_id" class="text-xs font-medium text-slate-600">Job Position</label>
                <select
                    id="lw_job_id"
                    wire:model.live="selectedJobId"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none focus:border-blue-400"
                >
                    <option value="">All Jobs</option>
                    @foreach ($jobOptions as $jobOption)
                        <option value="{{ $jobOption->id }}">
                            {{ $jobOption->title }} | {{ $jobOption->applicants_count }} applicant(s)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label for="lw_candidate_name" class="text-xs font-medium text-slate-600">Search by Name</label>
                <input
                    id="lw_candidate_name"
                    wire:model.live.debounce.300ms="selectedCandidateName"
                    type="text"
                    placeholder="Enter applicant name"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none focus:border-blue-400"
                >
            </div>

            <div class="flex flex-col gap-1">
                <label for="lw_candidate_email" class="text-xs font-medium text-slate-600">Select Applicant</label>
                <select
                    id="lw_candidate_email"
                    wire:model.live="selectedCandidateEmail"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none focus:border-blue-400"
                >
                    @forelse ($candidateSummaries as $candidateOption)
                        <option value="{{ $candidateOption->candidate_email }}">
                            {{ $candidateOption->name }} ({{ $candidateOption->email }}) | {{ $candidateOption->jobs_count }} job(s)
                        </option>
                    @empty
                        <option value="">No applicants for selected filters</option>
                    @endforelse
                </select>
            </div>
        </div>
    </form>

    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($selectedCandidate && $selectedApplicant)
        @php
            $notesOwnerName = $latestActivity->owner->name ?? auth()->user()?->name ?? '-';
            $deletePrompt = 'Delete application for '.($selectedCandidate->name ?? 'this applicant').' on '.($selectedApplicant->job->title ?? 'this position').'? This action cannot be undone.';
        @endphp

        <article class="grid gap-4 lg:grid-cols-[17rem_minmax(0,1fr)]">
            <aside class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-500">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19a6 6 0 0 0-12 0m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-lg font-semibold text-slate-900">{{ $selectedCandidate->name }}</p>
                        <p class="text-xs text-slate-500">Applicant</p>
                    </div>
                </div>

                <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-slate-500">Applied For</p>
                <div class="mt-3 space-y-2">
                    @foreach ($applicationsForCandidate as $application)
                        <button
                            type="button"
                            wire:key="app-{{ $application->id }}"
                            wire:click="selectApplication({{ $application->id }})"
                            class="w-full rounded-lg border px-3 py-2 text-left text-sm font-medium outline-none transition {{ (int) $selectedApplicant->id === (int) $application->id ? 'border-blue-600 bg-blue-600 text-white shadow-sm' : 'border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                        >
                            {{ $application->job->title ?? 'N/A' }}
                        </button>
                    @endforeach
                </div>
            </aside>

            <div class="space-y-3">
                <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                    <h3 class="text-2xl font-semibold text-slate-900">
                        Activity for {{ $selectedApplicant->job->title ?? 'N/A' }}
                    </h3>

                    <div class="mt-3 flex flex-col gap-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-sm font-semibold text-slate-700">Job Applied</span>
                        <span class="text-sm font-semibold text-slate-700">{{ optional($selectedApplicant->created_at)->format('jS M Y') }}</span>
                    </div>

                    {{-- ── Interview Scheduling (only for scheduled_interview status) ── --}}
                    @if(in_array($selectedApplicant->status, ['scheduled_interview', null, ''], true))
                        <div class="mt-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">
                                        <i class="fa-solid fa-calendar-check mr-1"></i> Interview Date &amp; Time
                                    </p>
                                    @if($selectedApplicant->interview_scheduled_at)
                                        <p class="mt-1 text-sm font-bold text-slate-900">
                                            {{ $selectedApplicant->interview_scheduled_at->format('l, jS M Y') }}
                                            <span class="text-blue-600">at {{ $selectedApplicant->interview_scheduled_at->format('h:i A') }}</span>
                                        </p>
                                        @if($selectedApplicant->meeting_link)
                                            <a href="{{ $selectedApplicant->meeting_link }}" target="_blank"
                                               class="mt-1 inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700 hover:underline">
                                                <i class="fa-solid fa-video"></i> Join Meeting
                                            </a>
                                        @endif
                                    @else
                                        <p class="mt-1 text-sm text-blue-500 font-medium">No interview date set yet.</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <button type="button" wire:click="openInterviewForm"
                                        wire:loading.attr="disabled" wire:target="openInterviewForm"
                                        class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                        <svg wire:loading wire:target="openInterviewForm" class="animate-spin h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                        <i wire:loading.remove wire:target="openInterviewForm" class="fa-solid fa-calendar-plus"></i>
                                        {{ $selectedApplicant->interview_scheduled_at ? 'Reschedule' : 'Set Date & Time' }}
                                    </button>
                                    @if($selectedApplicant->interview_scheduled_at)
                                        <button type="button"
                                            wire:click="clearInterviewDateTime"
                                            wire:confirm="Are you sure you want to clear the interview date?"
                                            wire:loading.attr="disabled" wire:target="clearInterviewDateTime"
                                            class="inline-flex items-center gap-1.5 rounded-md border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                            <svg wire:loading wire:target="clearInterviewDateTime" class="animate-spin h-3.5 w-3.5 shrink-0 text-red-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                            <i wire:loading.remove wire:target="clearInterviewDateTime" class="fa-solid fa-xmark"></i>
                                            Clear
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if($showInterviewForm)
                                <form wire:submit.prevent="saveInterviewDateTime" class="mt-3 space-y-3 rounded-lg border border-blue-200 bg-white p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">
                                        Schedule Interview for {{ $selectedApplicant->full_name }}
                                    </p>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">Date</label>
                                            <input type="date" wire:model="interviewDate"
                                                min="{{ now()->format('Y-m-d') }}"
                                                class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                                                required>
                                            @error('interviewDate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">Time</label>
                                            <input type="time" wire:model="interviewTime"
                                                class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                                                required>
                                            @error('interviewTime') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1">
                                            <i class="fa-solid fa-video mr-1 text-blue-500"></i> Meeting Link
                                            <span class="text-slate-400 font-normal">(Teams, Zoom, Meet — optional)</span>
                                        </label>
                                        <input type="url" wire:model="meetingLink"
                                            placeholder="https://teams.microsoft.com/l/meetup-join/..."
                                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                                        @error('meetingLink') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        <i class="fa-solid fa-envelope mr-1"></i>
                                        A confirmation email will be sent to <strong>{{ $selectedApplicant->contact_email }}</strong>.
                                    </p>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit"
                                            wire:loading.attr="disabled" wire:target="saveInterviewDateTime"
                                            class="inline-flex items-center gap-1.5 rounded-md bg-green-600 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-white hover:bg-green-700 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                            <svg wire:loading wire:target="saveInterviewDateTime" class="animate-spin h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                            <i wire:loading.remove wire:target="saveInterviewDateTime" class="fa-solid fa-paper-plane"></i>
                                            <span wire:loading wire:target="saveInterviewDateTime">Saving...</span>
                                            <span wire:loading.remove wire:target="saveInterviewDateTime">Save &amp; Send Email</span>
                                        </button>
                                        <button type="button" wire:click="$set('showInterviewForm', false)"
                                            class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endif

                    <div class="mt-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-green-700">Notes after application from job owner</p>
                        <p class="mt-2 text-sm font-semibold text-slate-900">Latest Activity</p>
                        <div class="mt-1 text-sm text-slate-700">
                            <span class="font-medium">{{ $notesOwnerName }}</span>
                            @if ($latestActivity?->notes)
                                <span>: {{ $latestActivity->notes }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- <div class="mt-3">
                        <button type="button" wire:click="toggleAddForm" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-800">
                            <span class="grid h-5 w-5 place-items-center rounded-full bg-blue-600 text-white">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg> Add the Activity
                            </span>
                             to Continue for {{ strtoupper($selectedApplicant->job->title ?? 'this role') }}
                        </button>
                    </div> --}}


<div class="mt-3 flex items-center gap-3">

<!-- Small Blue Pill Button -->
<button type="button" wire:click="toggleAddForm"
    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-full shadow transition cursor-pointer">

    <span class="text-lg leading-none">+</span>
    <span>Add the Activity</span>
</button>

<!-- Text outside button -->
<span class="text-base text-gray-800">
    to Continue for
    <span class="font-semibold">
        {{ strtoupper($selectedApplicant->job->title ?? 'THIS ROLE') }}
    </span>
</span>

</div>




                    @if ($showAddForm)
                        <form wire:submit.prevent="addActivity" class="mt-3 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <input
                                type="text"
                                wire:model.defer="activityTitle"
                                placeholder="Activity title for next process"
                                class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-400"
                                required
                            >
                            @error('activityTitle') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                            <textarea
                                wire:model.defer="activityNotes"
                                rows="3"
                                class="w-full rounded-md border border-slate-300 bg-white p-3 text-sm outline-none focus:border-blue-400"
                                placeholder="Notes after application from job owner"
                            ></textarea>
                            @error('activityNotes') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                            <p class="text-xs text-slate-500">Time is captured automatically when you save.</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="submit"
                                    wire:loading.attr="disabled" wire:target="addActivity"
                                    class="inline-flex items-center gap-1.5 rounded-md bg-green-600 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-white hover:bg-green-700 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                    <svg wire:loading wire:target="addActivity" class="animate-spin h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                    <span wire:loading wire:target="addActivity">Saving...</span>
                                    <span wire:loading.remove wire:target="addActivity">Save Activity</span>
                                </button>
                                <button type="button" wire:click="cancelAddActivity" class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    @endif
                </section>

                <div class="grid gap-3 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Time from applied to first activity</p>
                        <p class="mt-2 text-xl font-semibold text-slate-900">{{ $timeToNextActivity ?? 'No activity yet' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total process time</p>
                        <p class="mt-2 text-xl font-semibold text-slate-900">{{ $totalProcessTime ?? 'No activity yet' }}</p>
                    </div>
                </div>

                @if ($latestActivity)
                    <p class="px-1 text-xs text-slate-500">
                        Last updated by <strong class="text-green-500">{{ $latestActivity->owner->name ?? '-' }}</strong>
                        on {{ optional($latestActivity->activity_at)->format('jS M Y h:i A') }}
                    </p>
                @endif

                <p class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Latest {{ $activitiesPerPage }} activities
                </p>

                <div class="space-y-3">
                    @forelse ($activitiesForSelectedApplication as $activity)
                        <div class="rounded-xl border border-slate-200 bg-white p-4" wire:key="activity-{{ $activity->id }}">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1.5">
                                    <p class="text-base font-semibold text-blue-700">{{ $activity->title }}</p>
                                    @if ($activity->notes)
                                        <p class="text-sm text-slate-700">{{ $activity->notes }}</p>
                                    @endif
                                    <div class="space-y-1 text-xs">
                                        <p class="text-base text-green-500 font-bold">By {{ $activity->owner->name ?? '-' }} </p>
                                        <p class="text-slate-500">on {{ optional($activity->activity_at)->format('jS M Y h:i A') }}
                                        <p class="text-slate-500">From previous: {{ $activity->duration_from_previous }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="toggleReplyForm({{ $activity->id }})" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                        {{ ($showReplyForms[$activity->id] ?? false) ? 'Close' : 'Reply' }}
                                    </button>

                                    @if ((int) $activity->owner_id === (int) auth()->id())
                                        <button type="button" wire:click="startEditActivity({{ $activity->id }})" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteActivity({{ $activity->id }})"
                                            wire:confirm="Delete this activity entry?"
                                            class="rounded-md border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100"
                                        >
                                            Delete
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($activity->replies->isNotEmpty())
                                <div class="mt-4 space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Replies ({{ $activity->replies->count() }})
                                    </p>
                                    @foreach ($activity->replies as $reply)
                                        <div class="rounded-md border border-slate-200 bg-white px-3 py-2" wire:key="activity-reply-{{ $reply->id }}">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                                    <span class="font-semibold text-slate-700">{{ $reply->owner->name ?? 'Unknown recruiter' }}</span>
                                                    <span>{{ optional($reply->created_at)->format('jS M Y h:i A') }}</span>
                                                </div>

                                                @if ((int) $reply->owner_id === (int) auth()->id())
                                                    <button type="button" wire:click="startEditReply({{ $reply->id }})" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                                        Edit
                                                    </button>
                                                @endif
                                            </div>

                                            @if ($editingReplyId === (int) $reply->id)
                                                <form wire:submit.prevent="saveEditReply" class="mt-3 space-y-3 rounded-lg border border-blue-200 bg-blue-50/40 p-3">
                                                    <textarea
                                                        wire:model.defer="editReplyMessage"
                                                        rows="3"
                                                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-400"
                                                    ></textarea>
                                                    @error('editReplyMessage') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                                        <button type="submit"
                                                            wire:loading.attr="disabled" wire:target="saveEditReply"
                                                            class="inline-flex items-center gap-1.5 rounded-md bg-blue-700 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-white hover:bg-blue-800 disabled:opacity-60 disabled:cursor-not-allowed">
                                                            <svg wire:loading wire:target="saveEditReply" class="animate-spin h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                                            Update Reply
                                                        </button>
                                                        <button type="button" wire:click="cancelEditReply" class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                                            Cancel
                                                        </button>
                                                    </div>
                                                </form>
                                            @else
                                                <p class="mt-1 text-sm text-slate-700">{{ $reply->message }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($showReplyForms[$activity->id] ?? false)
                                <form wire:submit.prevent="addReply({{ $activity->id }})" class="mt-4 space-y-3 rounded-lg border border-indigo-200 bg-indigo-50/50 p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Reply to this activity</p>
                                    <textarea
                                        wire:model.defer="replyDrafts.{{ $activity->id }}"
                                        rows="3"
                                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-400"
                                        placeholder="Add your reply for the team"
                                    ></textarea>
                                    @error('replyDrafts.'.$activity->id) <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <button type="submit"
                                            wire:loading.attr="disabled" wire:target="addReply"
                                            class="inline-flex min-w-[120px] items-center justify-center gap-1.5 rounded-md border px-4 py-2 text-sm font-semibold shadow-sm cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                            style="background-color: #15803d; border-color: #15803d; color: #ffffff;">
                                            <svg wire:loading wire:target="addReply" class="animate-spin h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                            <span wire:loading wire:target="addReply">Posting...</span>
                                            <span wire:loading.remove wire:target="addReply">Add Reply</span>
                                        </button>
                                        <button type="button" wire:click="toggleReplyForm({{ $activity->id }})" class="inline-flex min-w-[100px] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            @endif

                            @if ($editingActivityId === (int) $activity->id)
                                <form wire:submit.prevent="saveEditActivity" class="mt-4 space-y-3 rounded-lg border border-blue-200 bg-blue-50/40 p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Edit activity details</p>
                                    <input
                                        type="text"
                                        wire:model.defer="editActivityTitle"
                                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-400"
                                        required
                                    >
                                    @error('editActivityTitle') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                                    <textarea
                                        wire:model.defer="editActivityNotes"
                                        rows="3"
                                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-400"
                                    ></textarea>
                                    @error('editActivityNotes') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                                    <p class="text-xs text-slate-500">Saving edits keeps the original activity time.</p>
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <button type="submit"
                                            wire:loading.attr="disabled" wire:target="saveEditActivity"
                                            class="inline-flex items-center gap-1.5 rounded-md bg-blue-700 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-white hover:bg-blue-800 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                            <svg wire:loading wire:target="saveEditActivity" class="animate-spin h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                            Update Activity
                                        </button>
                                        <button type="button" wire:click="cancelEditActivity" class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">No activities added for this job yet.</p>
                    @endforelse
                </div>

                @if ($activitiesForSelectedApplication->hasPages())
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        {{ $activitiesForSelectedApplication->links() }}
                    </div>
                @endif

                @if(auth()->user()?->hasRole('Senior Recruiter'))
                <div class="rounded-xl border border-red-200 bg-red-50/70 p-6 text-center">
                    <p class="text-sm font-medium text-slate-700">
                        Delete full application for {{ $selectedApplicant->job->title ?? 'this position' }}
                    </p>
                    <button
                        type="button"
                        wire:click="deleteApplication"
                        onclick="if(!confirm(@js($deletePrompt))){event.preventDefault();event.stopImmediatePropagation();return false;}"
                        class="mt-3 rounded-lg bg-red-600 px-8 py-2.5 text-sm font-semibold text-white hover:bg-red-700"
                    >
                        Delete
                    </button>
                </div>
                @endif
            </div>
        </article>
    @else
        <p class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">No applicant activity found for the selected filters.</p>
    @endif
</div>
