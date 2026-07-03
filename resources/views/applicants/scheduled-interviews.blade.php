<x-recruiter-layout title="Scheduled Interviews">
    <section
        class="flex flex-col gap-6"
        x-data="{
            pastOpen: false,
            feedbackOpen: false,
            feedbackUrl: '',
            feedbackName: '',
            feedbackJob: '',
            feedbackOutcome: '',
            feedbackNotes: '',
            openFeedback(data) {
                this.feedbackUrl     = data.url;
                this.feedbackName    = data.name;
                this.feedbackJob     = data.job;
                this.feedbackOutcome = data.outcome || '';
                this.feedbackNotes   = data.notes  || '';
                this.feedbackOpen    = true;
            }
        }"
    >

        {{-- Header --}}
        <div class="bg-white rounded-lg shadow-md p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Scheduled Interviews</h2>
                <p class="text-sm text-gray-500 mt-0.5">All interviews across your applicants</p>
            </div>
            <div class="flex items-center gap-3 flex-wrap">
                <div class="text-center px-4 py-2 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-2xl font-bold text-green-600">{{ $todayCount }}</p>
                    <p class="text-xs text-green-700 font-medium">Today</p>
                </div>
                <div class="text-center px-4 py-2 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="text-2xl font-bold text-blue-600">{{ $upcoming->count() }}</p>
                    <p class="text-xs text-blue-700 font-medium">Upcoming</p>
                </div>
                <div class="text-center px-4 py-2 bg-gray-50 border border-gray-200 rounded-lg">
                    <p class="text-2xl font-bold text-gray-500">{{ $past->count() }}</p>
                    <p class="text-xs text-gray-500 font-medium">Past</p>
                </div>
                @if($pendingFeedbackCount > 0)
                <div class="text-center px-4 py-2 bg-orange-50 border border-orange-300 rounded-lg">
                    <p class="text-2xl font-bold text-orange-500">{{ $pendingFeedbackCount }}</p>
                    <p class="text-xs text-orange-600 font-medium">Need Feedback</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Pending feedback alert --}}
        @if($pendingFeedbackCount > 0)
        <div class="flex items-start gap-3 bg-orange-50 border border-orange-200 rounded-lg px-5 py-4">
            <i class="fa fa-triangle-exclamation text-orange-400 mt-0.5 shrink-0"></i>
            <p class="text-sm text-orange-800">
                <span class="font-semibold">{{ $pendingFeedbackCount }} past interview{{ $pendingFeedbackCount !== 1 ? 's' : '' }}</span>
                {{ $pendingFeedbackCount !== 1 ? 'are' : 'is' }} missing feedback. Expand "Past Interviews" below to log the outcome and notes.
            </p>
        </div>
        @endif

        {{-- Upcoming Interviews --}}
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-2">
                <i class="fa fa-calendar-check text-green-500"></i>
                <h3 class="font-semibold text-gray-700">Upcoming</h3>
                <span class="ml-auto text-xs text-gray-400">{{ $upcoming->count() }} interview{{ $upcoming->count() !== 1 ? 's' : '' }}</span>
            </div>

            @if($upcoming->isEmpty())
                <p class="text-sm text-gray-400 px-6 py-8 text-center">No upcoming interviews scheduled.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b text-gray-500 text-xs uppercase bg-gray-50">
                                <th class="px-6 py-3">Date &amp; Time</th>
                                <th class="px-6 py-3">Candidate</th>
                                <th class="px-6 py-3">Position</th>
                                <th class="px-6 py-3">Outcome</th>
                                <th class="px-6 py-3">Meeting</th>
                                <th class="px-6 py-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($upcoming as $applicant)
                            @php
                                $isToday    = $applicant->interview_scheduled_at->isToday();
                                $isTomorrow = $applicant->interview_scheduled_at->isTomorrow();
                                $activityUrl = route('applicants.activity.livewire', [
                                    'candidate_email' => $applicant->contact_email,
                                    'application_id'  => $applicant->id,
                                ]);
                            @endphp
                            <tr class="border-b last:border-0 {{ $isToday ? 'bg-green-50' : 'hover:bg-gray-50' }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        @if($isToday)
                                            <span class="inline-block w-2 h-2 rounded-full bg-green-500 shrink-0"></span>
                                        @elseif($isTomorrow)
                                            <span class="inline-block w-2 h-2 rounded-full bg-blue-400 shrink-0"></span>
                                        @else
                                            <span class="inline-block w-2 h-2 rounded-full bg-gray-300 shrink-0"></span>
                                        @endif
                                        <div>
                                            <p class="font-semibold {{ $isToday ? 'text-green-700' : 'text-gray-800' }}">
                                                @if($isToday) Today
                                                @elseif($isTomorrow) Tomorrow
                                                @else {{ $applicant->interview_scheduled_at->format('D, d M Y') }}
                                                @endif
                                            </p>
                                            <p class="text-xs text-gray-500">{{ $applicant->interview_scheduled_at->format('h:i A') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('applicants.show', $applicant) }}" class="font-medium text-gray-800 hover:text-blue-600">
                                        {{ $applicant->full_name }}
                                    </a>
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $applicant->contact_email }}</p>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $applicant->job?->title ?? '—' }}</td>
                                <td class="px-6 py-4">
                                    @php
                                        $upOutcomeBadge = match($applicant->interview_outcome) {
                                            'passed'   => ['label' => 'Passed',  'class' => 'bg-green-100 text-green-700 border-green-200'],
                                            'failed'   => ['label' => 'Failed',  'class' => 'bg-red-100 text-red-700 border-red-200'],
                                            'on_hold'  => ['label' => 'On Hold', 'class' => 'bg-amber-100 text-amber-700 border-amber-200'],
                                            'no_show'  => ['label' => 'No Show', 'class' => 'bg-gray-100 text-gray-600 border-gray-200'],
                                            default    => null,
                                        };
                                    @endphp
                                    @if($upOutcomeBadge)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $upOutcomeBadge['class'] }}">
                                            {{ $upOutcomeBadge['label'] }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($applicant->meeting_link)
                                        <a href="{{ $applicant->meeting_link }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded">
                                            <i class="fa fa-video"></i> Join
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $upFeedbackUrl = route('applicants.interview-feedback', $applicant);
                                        $hasOutcome    = ! is_null($applicant->interview_outcome);
                                    @endphp
                                    <div class="flex items-center gap-3 flex-wrap">
                                        <a href="{{ $activityUrl }}"
                                           class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:text-indigo-800 font-medium">
                                            <i class="fa fa-chart-line"></i> Activity
                                        </a>
                                        <button type="button"
                                            @click="openFeedback({
                                                url:     '{{ $upFeedbackUrl }}',
                                                name:    @js($applicant->full_name),
                                                job:     @js($applicant->job?->title ?? '—'),
                                                outcome: @js($applicant->interview_outcome ?? ''),
                                                notes:   @js($applicant->interview_feedback ?? '')
                                            })"
                                            class="inline-flex items-center gap-1 text-xs font-medium
                                                   {{ $hasOutcome ? 'text-gray-500 hover:text-gray-700' : 'text-emerald-600 hover:text-emerald-800' }}">
                                            <i class="fa {{ $hasOutcome ? 'fa-pen' : 'fa-pen-to-square' }}"></i>
                                            {{ $hasOutcome ? 'Edit Feedback' : 'Log Feedback' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Past Interviews --}}
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <button type="button"
                    class="w-full px-6 py-4 border-b border-gray-100 flex items-center gap-2 text-left hover:bg-gray-50 transition-colors"
                    @click="pastOpen = !pastOpen">
                <i class="fa fa-clock text-gray-400"></i>
                <h3 class="font-semibold text-gray-600">Past Interviews</h3>
                <span class="ml-2 text-xs text-gray-400">{{ $past->count() }} interview{{ $past->count() !== 1 ? 's' : '' }}</span>
                @if($pendingFeedbackCount > 0)
                    <span class="ml-2 inline-flex items-center gap-1 px-2 py-0.5 bg-orange-100 text-orange-700 text-xs font-semibold rounded-full border border-orange-200">
                        <i class="fa fa-circle-exclamation text-[10px]"></i> {{ $pendingFeedbackCount }} pending
                    </span>
                @endif
                <i class="fa fa-chevron-down text-xs text-gray-400 ml-auto transition-transform duration-200" :class="pastOpen ? 'rotate-180' : ''"></i>
            </button>

            <div x-show="pastOpen" x-transition>
                @if($past->isEmpty())
                    <p class="text-sm text-gray-400 px-6 py-8 text-center">No past interviews on record.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead>
                                <tr class="border-b text-gray-500 text-xs uppercase bg-gray-50">
                                    <th class="px-6 py-3">Date &amp; Time</th>
                                    <th class="px-6 py-3">Candidate</th>
                                    <th class="px-6 py-3">Position</th>
                                    <th class="px-6 py-3">Outcome</th>
                                    <th class="px-6 py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($past as $applicant)
                                @php
                                    $activityUrl = route('applicants.activity.livewire', [
                                        'candidate_email' => $applicant->contact_email,
                                        'application_id'  => $applicant->id,
                                    ]);
                                    $feedbackUrl = route('applicants.interview-feedback', $applicant);
                                    $outcomeBadge = match($applicant->interview_outcome) {
                                        'passed'   => ['label' => 'Passed',   'class' => 'bg-green-100 text-green-700 border-green-200'],
                                        'failed'   => ['label' => 'Failed',   'class' => 'bg-red-100 text-red-700 border-red-200'],
                                        'on_hold'  => ['label' => 'On Hold',  'class' => 'bg-amber-100 text-amber-700 border-amber-200'],
                                        'no_show'  => ['label' => 'No Show',  'class' => 'bg-gray-100 text-gray-600 border-gray-200'],
                                        default    => null,
                                    };
                                @endphp
                                <tr class="border-b last:border-0 hover:bg-gray-50 {{ is_null($applicant->interview_outcome) ? 'bg-orange-50/40' : '' }}">
                                    <td class="px-6 py-3">
                                        <p class="text-gray-600">{{ $applicant->interview_scheduled_at->format('D, d M Y') }}</p>
                                        <p class="text-xs text-gray-400">{{ $applicant->interview_scheduled_at->format('h:i A') }}</p>
                                    </td>
                                    <td class="px-6 py-3">
                                        <a href="{{ route('applicants.show', $applicant) }}" class="font-medium text-gray-700 hover:text-blue-600">
                                            {{ $applicant->full_name }}
                                        </a>
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $applicant->contact_email }}</p>
                                    </td>
                                    <td class="px-6 py-3 text-gray-500">{{ $applicant->job?->title ?? '—' }}</td>
                                    <td class="px-6 py-3">
                                        @if($outcomeBadge)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $outcomeBadge['class'] }}">
                                                {{ $outcomeBadge['label'] }}
                                            </span>
                                            @if($applicant->interview_feedback)
                                                <p class="text-xs text-gray-400 mt-1 max-w-xs truncate" title="{{ $applicant->interview_feedback }}">
                                                    {{ Str::limit($applicant->interview_feedback, 50) }}
                                                </p>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border bg-orange-50 text-orange-600 border-orange-200">
                                                <i class="fa fa-circle-dot text-[9px]"></i> Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <a href="{{ $activityUrl }}"
                                               class="inline-flex items-center gap-1 text-xs text-indigo-500 hover:text-indigo-700 font-medium">
                                                <i class="fa fa-chart-line"></i> Activity
                                            </a>
                                            <button type="button"
                                                @click="openFeedback({
                                                    url:     '{{ $feedbackUrl }}',
                                                    name:    @js($applicant->full_name),
                                                    job:     @js($applicant->job?->title ?? '—'),
                                                    outcome: @js($applicant->interview_outcome ?? ''),
                                                    notes:   @js($applicant->interview_feedback ?? '')
                                                })"
                                                class="inline-flex items-center gap-1 text-xs font-medium
                                                       {{ is_null($applicant->interview_outcome)
                                                            ? 'text-orange-600 hover:text-orange-800'
                                                            : 'text-gray-500 hover:text-gray-700' }}">
                                                <i class="fa {{ is_null($applicant->interview_outcome) ? 'fa-pen-to-square' : 'fa-pen' }}"></i>
                                                {{ is_null($applicant->interview_outcome) ? 'Log Feedback' : 'Edit Feedback' }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- ── Feedback Modal ─────────────────────────────────────────────── --}}
        <div
            x-show="feedbackOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="feedbackOpen = false"
            style="display:none;"
        >
            {{-- Backdrop --}}
            <div class="absolute inset-0 bg-black/50" @click="feedbackOpen = false"></div>

            {{-- Panel --}}
            <div
                class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.stop
            >
                {{-- Modal header --}}
                <div class="bg-gradient-to-r from-blue-900 to-blue-700 px-6 py-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-bold text-white">Interview Feedback</h3>
                            <p class="text-blue-200 text-sm mt-0.5" x-text="feedbackName"></p>
                            <p class="text-blue-300 text-xs mt-0.5" x-text="feedbackJob"></p>
                        </div>
                        <button @click="feedbackOpen = false" class="text-blue-300 hover:text-white transition-colors mt-0.5">
                            <i class="fa fa-xmark text-lg"></i>
                        </button>
                    </div>
                </div>

                {{-- Form --}}
                <form method="POST" :action="feedbackUrl">
                    @csrf
                    <div class="px-6 py-5 space-y-5">

                        {{-- Outcome --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-3">Interview Outcome <span class="text-red-500">*</span></label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach([
                                    ['value' => 'passed',  'label' => 'Passed',  'icon' => 'fa-circle-check',    'color' => 'green'],
                                    ['value' => 'failed',  'label' => 'Failed',  'icon' => 'fa-circle-xmark',    'color' => 'red'],
                                    ['value' => 'on_hold', 'label' => 'On Hold', 'icon' => 'fa-circle-pause',    'color' => 'amber'],
                                    ['value' => 'no_show', 'label' => 'No Show', 'icon' => 'fa-circle-question', 'color' => 'gray'],
                                ] as $opt)
                                @php
                                    $colors = [
                                        'green' => 'border-green-300 bg-green-50 text-green-700',
                                        'red'   => 'border-red-300 bg-red-50 text-red-700',
                                        'amber' => 'border-amber-300 bg-amber-50 text-amber-700',
                                        'gray'  => 'border-gray-300 bg-gray-50 text-gray-600',
                                    ];
                                    $activeColors = [
                                        'green' => 'border-green-500 bg-green-100 ring-2 ring-green-300',
                                        'red'   => 'border-red-500 bg-red-100 ring-2 ring-red-300',
                                        'amber' => 'border-amber-500 bg-amber-100 ring-2 ring-amber-300',
                                        'gray'  => 'border-gray-500 bg-gray-100 ring-2 ring-gray-300',
                                    ];
                                @endphp
                                <label
                                    class="relative flex items-center gap-2 px-4 py-3 border-2 rounded-xl cursor-pointer transition-all select-none
                                           {{ $colors[$opt['color']] }}"
                                    :class="feedbackOutcome === '{{ $opt['value'] }}' ? '{{ $activeColors[$opt['color']] }}' : '{{ $colors[$opt['color']] }}'"
                                >
                                    <input type="radio" name="interview_outcome" value="{{ $opt['value'] }}"
                                           x-model="feedbackOutcome" class="sr-only">
                                    <i class="fa {{ $opt['icon'] }} text-base shrink-0"></i>
                                    <span class="text-sm font-semibold">{{ $opt['label'] }}</span>
                                    <i class="fa fa-check text-xs ml-auto"
                                       x-show="feedbackOutcome === '{{ $opt['value'] }}'"></i>
                                </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label for="interview_feedback" class="block text-sm font-semibold text-gray-700 mb-1.5">
                                Notes <span class="text-gray-400 font-normal">(optional)</span>
                            </label>
                            <textarea
                                id="interview_feedback"
                                name="interview_feedback"
                                x-model="feedbackNotes"
                                rows="4"
                                placeholder="Add notes about the candidate's performance, key highlights, or any follow-up actions…"
                                class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 resize-none focus:outline-none focus:ring-2 focus:ring-blue-300 focus:border-blue-400 placeholder:text-gray-400"
                            ></textarea>
                        </div>

                    </div>

                    {{-- Footer --}}
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-3">
                        <button type="button" @click="feedbackOpen = false"
                                class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-800 border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors">
                            Cancel
                        </button>
                        <button type="submit"
                                :disabled="!feedbackOutcome"
                                :class="feedbackOutcome ? 'bg-blue-700 hover:bg-blue-800' : 'bg-blue-300 cursor-not-allowed'"
                                class="px-5 py-2 text-sm font-semibold text-white rounded-lg transition-colors">
                            <i class="fa fa-floppy-disk mr-1.5"></i> Save Feedback
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </section>
</x-recruiter-layout>
