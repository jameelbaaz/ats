<div class="mx-auto w-full max-w-[96rem] space-y-4 rounded-2xl border border-slate-200 bg-[#f5f7fb] p-4 sm:p-6" data-pipeline-board>
    <section class="rounded-xl border border-slate-200 bg-white p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Recruitment Pipeline (Livewire)</h1>
                <p class="text-sm text-slate-500">Drag and drop applicants to update their status.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}" class="inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                    Go to Home
                </a>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                    Back to Dashboard
                </a>
            </div>
        </div>

        <div class="mt-4 grid gap-3 lg:grid-cols-3">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search applicant</span>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by name, email, or job title"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                >
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Filter by location</span>
                <div class="relative">
                    <i class="fa-solid fa-location-dot absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="locationSearch"
                        placeholder="e.g. London, Remote..."
                        class="w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 py-2 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                    >
                </div>
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jump to applicant</span>
                <select
                    wire:model.live="selectedApplicantId"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                >
                    <option value="">Select an applicant</option>
                    @foreach ($applicantOptions as $option)
                        <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        @if ($showBoard)
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-700">
                    Showing {{ $filteredApplicantsCount }} of {{ $totalApplicantsCount }} applicants
                </span>

                @if ($search !== '' || $locationSearch !== '' || $focusApplicantId)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="rounded-full border border-slate-300 bg-white px-3 py-1 font-medium text-slate-600 transition hover:bg-slate-50"
                    >
                        Clear filters
                    </button>
                @endif
            </div>
        @endif
    </section>

    @if ($showBoard)
        @if ($focusedApplicant)
            <section class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                Focused applicant: <strong>{{ $focusedApplicant->full_name }}</strong> ({{ $focusedApplicant->contact_email }}) in
                <strong>{{ $focusedApplicantStatusLabel }}</strong>
            </section>
        @endif

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <section class="rounded-xl border border-blue-200 bg-blue-50/70 p-3 sm:p-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-blue-800">Interview Scheduled</h2>
                <span data-count-for="scheduled_interview" class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $scheduledApplicants->count() }}</span>
            </div>
            <div class="kanban-column min-h-[24rem] space-y-3 rounded-lg border border-blue-100 bg-white/80 p-3" data-status="scheduled_interview">
                @foreach ($scheduledApplicants as $applicant)
                    <article class="candidate-card cursor-move rounded-lg border border-slate-200 bg-white p-3 shadow-sm {{ (int) ($focusApplicantId ?? 0) === (int) $applicant->id ? 'ring-2 ring-indigo-500 ring-offset-1' : '' }}" data-id="{{ $applicant->id }}" data-applicant-id="{{ $applicant->id }}">
                        <p class="text-sm font-semibold text-slate-900">{{ $applicant->full_name }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $applicant->contact_email }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ optional($applicant->created_at)->format('jS M Y h:i A') }}</p>
                        <p class="mt-2 text-xs font-medium text-slate-500">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        @php
                            $_req = collect(explode(',', $applicant->job?->tags ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_app = collect(explode(',', $applicant->skills ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_hit = $_req->filter(fn($s) => $_app->contains(fn($a) => str_contains($a, $s) || str_contains($s, $a)));
                            $_pct = $_req->count() > 0 ? round(($_hit->count() / $_req->count()) * 100) : null;
                        @endphp
                        @if($_pct !== null)
                            <span class="mt-1 inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $_pct >= 75 ? 'bg-green-50 text-green-700 border-green-200' : ($_pct >= 40 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-red-50 text-red-700 border-red-200') }}">
                                Skills {{ $_hit->count() }}/{{ $_req->count() }} &middot; {{ $_pct }}%
                            </span>
                        @elseif($_app->count() > 0)
                            <span class="mt-1 inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-600">
                                {{ $_app->count() }} {{ Str::plural('skill', $_app->count()) }}
                            </span>
                        @endif
                        <a href="{{ route('applicants.activity.livewire', ['candidate_email' => $applicant->contact_email, 'candidate_name' => $applicant->full_name, 'application_id' => $applicant->id]) }}"
                           class="mt-1.5 inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                            Interview Scheduled
                        </a>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('applicants.show', $applicant) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                View Profile
                            </a>
                            @if(($applicantCountByUser[$applicant->user_id] ?? 1) > 1)
                                <button
                                    wire:click="filterByApplicantUser('{{ $applicant->contact_email }}')"
                                    class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100 border border-indigo-200"
                                    title="Show all applications by {{ $applicant->full_name }}"
                                >
                                    <i class="fa fa-layer-group"></i>
                                    {{ $applicantCountByUser[$applicant->user_id] }} posts applied
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
                <p class="empty-message rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-500 {{ $scheduledApplicants->count() ? 'hidden' : '' }}">No applicants</p>
            </div>
        </section>

        <section class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 sm:p-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-amber-800">In Review</h2>
                <span data-count-for="in_review" class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-amber-700">{{ $inReviewApplicants->count() }}</span>
            </div>
            <div class="kanban-column min-h-[24rem] space-y-3 rounded-lg border border-amber-100 bg-white/80 p-3" data-status="in_review">
                @foreach ($inReviewApplicants as $applicant)
                    <article class="candidate-card cursor-move rounded-lg border border-slate-200 bg-white p-3 shadow-sm {{ (int) ($focusApplicantId ?? 0) === (int) $applicant->id ? 'ring-2 ring-indigo-500 ring-offset-1' : '' }}" data-id="{{ $applicant->id }}" data-applicant-id="{{ $applicant->id }}">
                        <p class="text-sm font-semibold text-slate-900">{{ $applicant->full_name }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $applicant->contact_email }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ optional($applicant->created_at)->format('jS M Y h:i A') }}</p>
                        <p class="mt-2 text-xs font-medium text-slate-500">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        @php
                            $_req = collect(explode(',', $applicant->job?->tags ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_app = collect(explode(',', $applicant->skills ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_hit = $_req->filter(fn($s) => $_app->contains(fn($a) => str_contains($a, $s) || str_contains($s, $a)));
                            $_pct = $_req->count() > 0 ? round(($_hit->count() / $_req->count()) * 100) : null;
                        @endphp
                        @if($_pct !== null)
                            <span class="mt-1 inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $_pct >= 75 ? 'bg-green-50 text-green-700 border-green-200' : ($_pct >= 40 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-red-50 text-red-700 border-red-200') }}">
                                Skills {{ $_hit->count() }}/{{ $_req->count() }} &middot; {{ $_pct }}%
                            </span>
                        @elseif($_app->count() > 0)
                            <span class="mt-1 inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-600">
                                {{ $_app->count() }} {{ Str::plural('skill', $_app->count()) }}
                            </span>
                        @endif
                        @if($search !== '' || $focusApplicantId)
                            @php
                                $statusStyle = match(true) {
                                    in_array($applicant->status, [null, '', 'scheduled_interview']) => ['label' => 'Interview Scheduled', 'cls' => 'bg-blue-50 text-blue-700 border-blue-200'],
                                    $applicant->status === 'in_review' => ['label' => 'In Review',    'cls' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                    $applicant->status === 'selected'  => ['label' => 'Selected',     'cls' => 'bg-green-50 text-green-700 border-green-200'],
                                    default                            => ['label' => 'Not Selected', 'cls' => 'bg-red-50 text-red-700 border-red-200'],
                                };
                            @endphp
                            <span class="mt-1.5 inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $statusStyle['cls'] }}">
                                {{ $statusStyle['label'] }}
                            </span>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('applicants.show', $applicant) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                View Profile
                            </a>
                            @if(($applicantCountByUser[$applicant->user_id] ?? 1) > 1)
                                <button
                                    wire:click="filterByApplicantUser('{{ $applicant->contact_email }}')"
                                    class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100 border border-indigo-200"
                                    title="Show all applications by {{ $applicant->full_name }}"
                                >
                                    <i class="fa fa-layer-group"></i>
                                    {{ $applicantCountByUser[$applicant->user_id] }} posts applied
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
                <p class="empty-message rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-500 {{ $inReviewApplicants->count() ? 'hidden' : '' }}">No applicants</p>
            </div>
        </section>

        <section class="rounded-xl border border-green-200 bg-green-50/70 p-3 sm:p-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-green-800">Selected</h2>
                <span data-count-for="selected" class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-green-700">{{ $selectedApplicants->count() }}</span>
            </div>
            <div class="kanban-column min-h-[24rem] space-y-3 rounded-lg border border-green-100 bg-white/80 p-3" data-status="selected">
                @foreach ($selectedApplicants as $applicant)
                    <article class="candidate-card cursor-move rounded-lg border border-slate-200 bg-white p-3 shadow-sm {{ (int) ($focusApplicantId ?? 0) === (int) $applicant->id ? 'ring-2 ring-indigo-500 ring-offset-1' : '' }}" data-id="{{ $applicant->id }}" data-applicant-id="{{ $applicant->id }}">
                        <p class="text-sm font-semibold text-slate-900">{{ $applicant->full_name }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $applicant->contact_email }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ optional($applicant->created_at)->format('jS M Y h:i A') }}</p>
                        <p class="mt-2 text-xs font-medium text-slate-500">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        @php
                            $_req = collect(explode(',', $applicant->job?->tags ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_app = collect(explode(',', $applicant->skills ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_hit = $_req->filter(fn($s) => $_app->contains(fn($a) => str_contains($a, $s) || str_contains($s, $a)));
                            $_pct = $_req->count() > 0 ? round(($_hit->count() / $_req->count()) * 100) : null;
                        @endphp
                        @if($_pct !== null)
                            <span class="mt-1 inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $_pct >= 75 ? 'bg-green-50 text-green-700 border-green-200' : ($_pct >= 40 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-red-50 text-red-700 border-red-200') }}">
                                Skills {{ $_hit->count() }}/{{ $_req->count() }} &middot; {{ $_pct }}%
                            </span>
                        @elseif($_app->count() > 0)
                            <span class="mt-1 inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-600">
                                {{ $_app->count() }} {{ Str::plural('skill', $_app->count()) }}
                            </span>
                        @endif
                        @if($search !== '' || $focusApplicantId)
                            @php
                                $statusStyle = match(true) {
                                    in_array($applicant->status, [null, '', 'scheduled_interview']) => ['label' => 'Interview Scheduled', 'cls' => 'bg-blue-50 text-blue-700 border-blue-200'],
                                    $applicant->status === 'in_review' => ['label' => 'In Review',    'cls' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                    $applicant->status === 'selected'  => ['label' => 'Selected',     'cls' => 'bg-green-50 text-green-700 border-green-200'],
                                    default                            => ['label' => 'Not Selected', 'cls' => 'bg-red-50 text-red-700 border-red-200'],
                                };
                            @endphp
                            <span class="mt-1.5 inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $statusStyle['cls'] }}">
                                {{ $statusStyle['label'] }}
                            </span>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('applicants.show', $applicant) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                View Profile
                            </a>
                            @if(($applicantCountByUser[$applicant->user_id] ?? 1) > 1)
                                <button
                                    wire:click="filterByApplicantUser('{{ $applicant->contact_email }}')"
                                    class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100 border border-indigo-200"
                                    title="Show all applications by {{ $applicant->full_name }}"
                                >
                                    <i class="fa fa-layer-group"></i>
                                    {{ $applicantCountByUser[$applicant->user_id] }} posts applied
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
                <p class="empty-message rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-500 {{ $selectedApplicants->count() ? 'hidden' : '' }}">No applicants</p>
            </div>
        </section>

        <section class="rounded-xl border border-red-200 bg-red-50/70 p-3 sm:p-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-red-800">Not Selected</h2>
                <span data-count-for="not_selected" class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-red-700">{{ $notSelectedApplicants->count() }}</span>
            </div>
            <div class="kanban-column min-h-[24rem] space-y-3 rounded-lg border border-red-100 bg-white/80 p-3" data-status="not_selected">
                @foreach ($notSelectedApplicants as $applicant)
                    <article class="candidate-card cursor-move rounded-lg border border-slate-200 bg-white p-3 shadow-sm {{ (int) ($focusApplicantId ?? 0) === (int) $applicant->id ? 'ring-2 ring-indigo-500 ring-offset-1' : '' }}" data-id="{{ $applicant->id }}" data-applicant-id="{{ $applicant->id }}">
                        <p class="text-sm font-semibold text-slate-900">{{ $applicant->full_name }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $applicant->contact_email }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ optional($applicant->created_at)->format('jS M Y h:i A') }}</p>
                        <p class="mt-2 text-xs font-medium text-slate-500">Job: {{ $applicant->job->title ?? 'N/A' }}</p>
                        @php
                            $_req = collect(explode(',', $applicant->job?->tags ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_app = collect(explode(',', $applicant->skills ?? ''))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                            $_hit = $_req->filter(fn($s) => $_app->contains(fn($a) => str_contains($a, $s) || str_contains($s, $a)));
                            $_pct = $_req->count() > 0 ? round(($_hit->count() / $_req->count()) * 100) : null;
                        @endphp
                        @if($_pct !== null)
                            <span class="mt-1 inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $_pct >= 75 ? 'bg-green-50 text-green-700 border-green-200' : ($_pct >= 40 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-red-50 text-red-700 border-red-200') }}">
                                Skills {{ $_hit->count() }}/{{ $_req->count() }} &middot; {{ $_pct }}%
                            </span>
                        @elseif($_app->count() > 0)
                            <span class="mt-1 inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-600">
                                {{ $_app->count() }} {{ Str::plural('skill', $_app->count()) }}
                            </span>
                        @endif
                        @if($search !== '' || $focusApplicantId)
                            @php
                                $statusStyle = match(true) {
                                    in_array($applicant->status, [null, '', 'scheduled_interview']) => ['label' => 'Interview Scheduled', 'cls' => 'bg-blue-50 text-blue-700 border-blue-200'],
                                    $applicant->status === 'in_review' => ['label' => 'In Review',    'cls' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                    $applicant->status === 'selected'  => ['label' => 'Selected',     'cls' => 'bg-green-50 text-green-700 border-green-200'],
                                    default                            => ['label' => 'Not Selected', 'cls' => 'bg-red-50 text-red-700 border-red-200'],
                                };
                            @endphp
                            <span class="mt-1.5 inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {{ $statusStyle['cls'] }}">
                                {{ $statusStyle['label'] }}
                            </span>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('applicants.show', $applicant) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                View Profile
                            </a>
                            @if(($applicantCountByUser[$applicant->user_id] ?? 1) > 1)
                                <button
                                    wire:click="filterByApplicantUser('{{ $applicant->contact_email }}')"
                                    class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100 border border-indigo-200"
                                    title="Show all applications by {{ $applicant->full_name }}"
                                >
                                    <i class="fa fa-layer-group"></i>
                                    {{ $applicantCountByUser[$applicant->user_id] }} posts applied
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
                <p class="empty-message rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-500 {{ $notSelectedApplicants->count() ? 'hidden' : '' }}">No applicants</p>
            </div>
        </section>
        </div>
    @else
        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-white py-20 text-center">
            <svg class="mb-4 h-12 w-12 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
            </svg>
            <p class="text-sm font-semibold text-slate-600">Search to view the pipeline</p>
            <p class="mt-1 text-xs text-slate-400">Type an applicant name, email, or job title above to see results.</p>
        </div>
    @endif

    @once
        @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
        @endpush
    @endonce

    @script
        <script>
            const initPipelineSortables = () => {
                const board = document.querySelector('[data-pipeline-board]');
                if (!board || typeof Sortable === 'undefined' || !window.Livewire) {
                    return;
                }

                const componentId = board.getAttribute('wire:id');
                const component = componentId ? Livewire.find(componentId) : null;
                if (!component) {
                    return;
                }

                const toggleEmptyState = (column) => {
                    const hasCards = column.querySelector('.candidate-card') !== null;
                    const emptyMessage = column.querySelector('.empty-message');
                    const status = column.dataset.status;
                    const countBadge = status ? board.querySelector('[data-count-for="' + status + '"]') : null;
                    if (emptyMessage) {
                        emptyMessage.classList.toggle('hidden', hasCards);
                    }
                    if (countBadge) {
                        countBadge.textContent = String(column.querySelectorAll('.candidate-card').length);
                    }
                };

                board.querySelectorAll('.kanban-column').forEach((column) => {
                    toggleEmptyState(column);

                    if (column.dataset.sortableBound === '1') {
                        return;
                    }

                    column.dataset.sortableBound = '1';

                    new Sortable(column, {
                        group: 'pipeline-shared',
                        animation: 150,
                        draggable: '.candidate-card',
                        onEnd: async (evt) => {
                            const candidateId = parseInt(evt.item.dataset.id || '0', 10);
                            const newStatus = evt.to.dataset.status;
                            const oldStatus = evt.from.dataset.status;

                            toggleEmptyState(evt.from);
                            toggleEmptyState(evt.to);

                            if (!candidateId || !newStatus || newStatus === oldStatus) {
                                return;
                            }

                            try {
                                await component.call('updateStatus', candidateId, newStatus);
                            } catch (error) {
                                window.location.reload();
                            }
                        },
                    });
                });

                const focusApplicantId = @js($focusApplicantId);
                if (focusApplicantId) {
                    const focusedCard = board.querySelector('[data-applicant-id="' + focusApplicantId + '"]');
                    if (focusedCard) {
                        focusedCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            };

            document.addEventListener('livewire:initialized', initPipelineSortables);
            document.addEventListener('livewire:navigated', initPipelineSortables);
            Livewire.hook('commit', ({ succeed }) => {
                succeed(() => queueMicrotask(initPipelineSortables));
            });
            window.addEventListener('load', initPipelineSortables);
            initPipelineSortables();
        </script>
    @endscript
</div>
