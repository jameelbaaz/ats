<x-layout>
    <section class="mx-auto w-full max-w-[96rem] space-y-5 rounded-2xl border border-slate-300 bg-slate-100 p-4 sm:p-6 lg:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-3xl font-bold tracking-tight text-slate-800">Activity</h1>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Back to Dashboard
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif

        @if ($jobOptions->isNotEmpty())
            <form method="GET" action="{{ route('applicants.activity') }}" class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                <div class="flex flex-col gap-1 sm:w-80">
                    <label for="job_id" class="text-sm font-semibold text-slate-700">Filter By Job:</label>
                    <select
                        id="job_id"
                        name="job_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm"
                        onchange="this.form.submit()"
                    >
                        <option value="" {{ (int) $selectedJobId === 0 ? 'selected' : '' }}>All Jobs</option>
                        @foreach ($jobOptions as $jobOption)
                            <option value="{{ $jobOption->id }}" {{ (int) $selectedJobId === (int) $jobOption->id ? 'selected' : '' }}>
                                {{ $jobOption->title }} | {{ $jobOption->applicants_count }} applicant(s)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="flex flex-col gap-1 sm:w-80">
                        <label for="candidate_name" class="text-sm font-semibold text-slate-700">Filter By Name:</label>
                        <input
                            id="candidate_name"
                            name="candidate_name"
                            type="text"
                            value="{{ $selectedCandidateName }}"
                            placeholder="Enter applicant name"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm"
                        >
                    </div>
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">
                        Apply
                    </button>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="candidate_email" class="text-sm font-semibold text-slate-700">Select Applicant:</label>
                    <select
                        id="candidate_email"
                        name="candidate_email"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm"
                        onchange="this.form.submit()"
                    >
                        @forelse ($candidateSummaries as $candidateOption)
                            <option value="{{ $candidateOption->candidate_email }}" {{ (string) $selectedCandidateEmail === (string) $candidateOption->candidate_email ? 'selected' : '' }}>
                                {{ $candidateOption->name }} ({{ $candidateOption->email }}) | {{ $candidateOption->jobs_count }} job(s)
                            </option>
                        @empty
                            <option value="">No applicants for selected filters</option>
                        @endforelse
                    </select>
                </div>
            </form>
        @endif

        @if ($selectedCandidate && $selectedApplicant)
            @php
                $notesOwnerName = $latestActivity->owner->name ?? auth()->user()?->name ?? '-';
            @endphp
            <article class="min-h-[70vh] border border-slate-400 bg-[#e6e6e6] p-4 sm:p-8">
                <div class="grid gap-8 lg:grid-cols-[22rem_minmax(0,1fr)]">
                    <aside class="space-y-4">
                        <h2 class="text-4xl font-extrabold leading-tight text-slate-900 sm:text-5xl">{{ $selectedCandidate->name }}</h2>
                        <p class="text-3xl leading-tight text-slate-900 sm:text-5xl">Applied for</p>

                        <div class="space-y-2">
                            @foreach ($applicationsForCandidate as $application)
                                <a
                                    href="{{ route('applicants.activity', ['job_id' => $selectedJobId, 'candidate_name' => $selectedCandidateName, 'candidate_email' => $selectedCandidateEmail, 'application_id' => $application->id]) }}"
                                    class="block border px-4 py-2 text-2xl leading-tight outline-none transition {{ (int) $selectedApplicant->id === (int) $application->id ? 'border-blue-900 bg-blue-700 text-white' : 'border-slate-500 bg-[#f3f3f3] text-slate-900 hover:bg-slate-200' }}"
                                >
                                    {{ $application->job->title ?? 'N/A' }}
                                </a>
                            @endforeach
                        </div>
                    </aside>

                    <div class="space-y-6">
                        <h3 class="text-3xl font-semibold text-slate-900 sm:text-5xl">
                            Activity for {{ $selectedApplicant->job->title ?? 'N/A' }}
                        </h3>

                        <div class="flex flex-col gap-2 border border-slate-500 bg-[#f0f0f0] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-2xl font-medium text-slate-900 sm:text-4xl">Job Applied</span>
                            <span class="text-2xl font-semibold text-slate-900 sm:text-4xl">{{ optional($selectedApplicant->created_at)->format('jS M Y') }}</span>
                        </div>

                        <div class="border border-slate-500 bg-green-300 px-4 py-5">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-2xl text-slate-900 sm:text-4xl">Notes after application From Job Owner</p>
                                <p class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $notesOwnerName }}</p>
                            </div>
                            @if ($latestActivity?->notes)
                                <p class="mt-3 text-lg text-slate-900 sm:text-2xl">{{ $latestActivity->notes }}</p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('applicants.activity.store', $selectedApplicant) }}" class="space-y-4" x-data="{ openActivityForm: {{ $errors->any() ? 'true' : 'false' }} }">
                            @csrf
                            <input type="hidden" name="job_id" value="{{ $selectedJobId }}">
                            <input type="hidden" name="candidate_name" value="{{ $selectedCandidateName }}">
                            <input type="hidden" name="candidate_email" value="{{ $selectedCandidateEmail }}">
                            <input type="hidden" name="application_id" value="{{ $selectedApplicant->id }}">

                            <button type="button" @click="openActivityForm = !openActivityForm" class="flex w-full items-center gap-4 px-3 py-2 text-left text-2xl font-bold text-slate-900 sm:text-4xl">
                                <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-lime-500 text-4xl leading-none text-white">+</span>
                                <span>Add the Activity to Continue for {{ strtolower($selectedApplicant->job->title ?? 'this role') }}</span>
                            </button>

                            <div x-show="openActivityForm" x-transition class="space-y-3 border border-slate-400 bg-[#f8f8f8] p-4" style="display: none;">
                                <input
                                    type="text"
                                    name="activity_title"
                                    value="{{ old('activity_title') }}"
                                    placeholder="Activity title for next process"
                                    class="w-full border border-slate-400 bg-white px-3 py-2 text-base"
                                    required
                                >
                                <textarea
                                    name="activity_notes"
                                    rows="3"
                                    class="w-full border border-slate-400 bg-white p-3 text-base"
                                    placeholder="Notes after application from job owner"
                                >{{ old('activity_notes') }}</textarea>
                                <p class="text-xs text-slate-600">Time is captured automatically when you save.</p>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                                        Save Activity
                                    </button>
                                    <button
                                        type="button"
                                        @click="openActivityForm = false"
                                        class="border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100"
                                    >
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="grid gap-3 md:grid-cols-2">
                            <div class="border border-slate-400 bg-[#f0f0f0] p-4">
                                <p class="text-base font-semibold text-slate-900">Time from applied to first activity</p>
                                <p class="mt-1 text-xl text-slate-700">{{ $timeToNextActivity ?? 'No activity yet' }}</p>
                            </div>
                            <div class="border border-slate-400 bg-[#f0f0f0] p-4">
                                <p class="text-base font-semibold text-slate-900">Total process time (applied to latest stage)</p>
                                <p class="mt-1 text-xl text-slate-700">{{ $totalProcessTime ?? 'No activity yet' }}</p>
                            </div>
                        </div>

                        @if ($latestActivity)
                            <p class="text-sm text-slate-700">
                                Last updated by <strong>{{ $latestActivity->owner->name ?? '-' }}</strong>
                                on {{ optional($latestActivity->activity_at)->format('jS M Y h:i A') }}
                            </p>
                        @endif

                        <div class="space-y-3">
                            @forelse ($activitiesForSelectedApplication as $activity)
                                <div class="border border-slate-300 bg-[#f8f8f8] p-4" x-data="{ openEdit: false }">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="space-y-2">
                                            <p class="text-xl font-semibold text-slate-800">{{ $activity->title }}</p>
                                            @if ($activity->notes)
                                                <p class="text-base text-slate-700">{{ $activity->notes }}</p>
                                            @endif
                                            <div class="space-y-1 text-sm text-slate-600">
                                                <p>By {{ $activity->owner->name ?? '-' }} on {{ optional($activity->activity_at)->format('jS M Y h:i A') }}</p>
                                                <p>From previous activity: {{ $activity->duration_from_previous }}</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="openEdit = !openEdit" class="border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('applicants.activity.delete', [$selectedApplicant, $activity]) }}" onsubmit="return confirm('Delete this activity entry?')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="job_id" value="{{ $selectedJobId }}">
                                                <input type="hidden" name="candidate_name" value="{{ $selectedCandidateName }}">
                                                <input type="hidden" name="candidate_email" value="{{ $selectedCandidateEmail }}">
                                                <input type="hidden" name="application_id" value="{{ $selectedApplicant->id }}">
                                                <button type="submit" class="border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-100">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <form x-show="openEdit" x-transition method="POST" action="{{ route('applicants.activity.update', [$selectedApplicant, $activity]) }}" class="mt-4 space-y-2 border border-slate-300 bg-white p-3" style="display: none;">
                                        @csrf
                                        <input type="hidden" name="job_id" value="{{ $selectedJobId }}">
                                        <input type="hidden" name="candidate_name" value="{{ $selectedCandidateName }}">
                                        <input type="hidden" name="candidate_email" value="{{ $selectedCandidateEmail }}">
                                        <input type="hidden" name="application_id" value="{{ $selectedApplicant->id }}">
                                        <input
                                            type="text"
                                            name="activity_title"
                                            value="{{ old('activity_title', $activity->title) }}"
                                            class="w-full border border-slate-400 px-3 py-2 text-sm"
                                            required
                                        >
                                        <textarea
                                            name="activity_notes"
                                            rows="3"
                                            class="w-full border border-slate-400 px-3 py-2 text-sm"
                                        >{{ old('activity_notes', $activity->notes) }}</textarea>
                                        <p class="text-xs text-slate-600">Saving edits updates this activity time automatically.</p>
                                        <div class="flex items-center gap-2">
                                            <button type="submit" class="bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                                Update Activity
                                            </button>
                                            <button
                                                type="button"
                                                @click="openEdit = false"
                                                class="border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100"
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @empty
                                <p class="border border-slate-300 bg-[#f8f8f8] px-4 py-3 text-sm text-slate-600">No activities added for this job yet.</p>
                            @endforelse
                        </div>
                    </div>

                    @if(auth()->user()?->hasRole('Senior Recruiter'))
                    <div class="space-y-2 pt-10 lg:col-start-2 lg:pt-24">
                        <p class="text-3xl text-slate-900 sm:text-4xl">
                            Deletes the Activity for the user on {{ $selectedApplicant->job->title ?? 'this position' }}
                        </p>
                        @php
                            $deleteApplicationPrompt = 'Delete application for '.($selectedCandidate->name ?? 'this applicant').' on '.($selectedApplicant->job->title ?? 'this position').'? This action cannot be undone.';
                        @endphp
                        <form method="POST" action="{{ route('applicant.destroy', $selectedApplicant->id) }}?from=activity">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="job_id" value="{{ $selectedJobId }}">
                            <input type="hidden" name="candidate_name" value="{{ $selectedCandidateName }}">
                            <input type="hidden" name="candidate_email" value="{{ $selectedCandidateEmail }}">
                            <input type="hidden" name="application_id" value="{{ $selectedApplicant->id }}">
                            <button
                                type="button"
                                onclick="if (confirm(@js($deleteApplicationPrompt))) { this.form.submit(); }"
                                class="bg-red-600 px-10 py-3 text-4xl font-bold text-white hover:bg-red-700"
                            >
                                Delete
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
            </article>
        @else
            <p class="rounded-lg border border-slate-200 bg-white px-4 py-3 text-slate-600">No applicant activity found for the selected user.</p>
        @endif
    </section>
</x-layout>
