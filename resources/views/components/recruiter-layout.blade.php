@props(['title' => null, 'showSidebar' => true])

@php
    $scheduledInterviews = auth()->check()
        ? \App\Models\Applicant::query()
            ->visibleToRecruiter()
            ->whereNotNull('interview_scheduled_at')
            ->where('interview_scheduled_at', '>=', now()->startOfDay())
            ->with('job:id,title')
            ->orderBy('interview_scheduled_at')
            ->limit(10)
            ->get(['id', 'full_name', 'job_id', 'interview_scheduled_at', 'contact_email'])
        : collect();

    $sidebarLinks = [
        ['route' => 'dashboard.recruiter',              'icon' => 'fa-gauge',          'label' => 'Dashboard'],
        ['route' => 'applicants.activity.livewire',     'icon' => 'fa-chart-line',     'label' => 'Activity Board'],
        ['route' => 'applicants.pipeline.livewire',     'icon' => 'fa-table-columns',  'label' => 'Pipeline'],
        ['route' => 'dashboard.recruitment',            'icon' => 'fa-users',          'label' => 'Applicants'],
        ['route' => 'dashboard.jobs',                   'icon' => 'fa-briefcase',      'label' => 'Job Listings'],
        ['route' => 'applicants.scheduled-interviews',  'icon' => 'fa-calendar-check', 'label' => 'Interviews'],
    ];
@endphp

<x-layout :title="$title" :fullWidth="true">
    <div class="flex flex-col md:flex-row gap-6">

        {{-- ── Sidebar (desktop only) ───────────────────────────────────── --}}
        @if($showSidebar)
        <aside class="hidden md:block w-56 lg:w-64 shrink-0">
            <nav class="bg-white rounded-lg shadow-md overflow-hidden sticky top-4">

                {{-- Identity strip --}}
                <div class="bg-blue-900 px-4 py-4">
                    <p class="text-xs font-semibold text-blue-300 uppercase tracking-wider mb-1">Recruiter Panel</p>
                    <p class="text-sm text-white font-medium truncate">{{ auth()->user()?->name }}</p>
                    @role('Senior Recruiter')
                        <span class="inline-block mt-1.5 text-xs bg-purple-500 text-white px-2 py-0.5 rounded-full">
                            Senior Recruiter
                        </span>
                    @else
                        <span class="inline-block mt-1.5 text-xs bg-blue-400 text-white px-2 py-0.5 rounded-full">
                            Recruiter
                        </span>
                    @endrole
                </div>

                {{-- Navigation --}}

                <ul class="py-2">
                    @foreach($sidebarLinks as $link)
                        @php $active = request()->routeIs($link['route']); @endphp
                        <li>
                            <a href="{{ route($link['route']) }}"
                               class="flex items-center gap-3 px-4 py-2.5 text-sm border-l-4 transition-colors
                                      {{ $active
                                            ? 'border-blue-600 bg-blue-50 text-blue-700 font-semibold'
                                            : 'border-transparent text-gray-700 hover:bg-gray-50 hover:border-gray-300' }}">
                                <i class="fa {{ $link['icon'] }} w-4 text-center"></i>
                                {{ $link['label'] }}
                            </a>
                        </li>
                    @endforeach

                    @role('Senior Recruiter')
                        @php $active = request()->routeIs('recruiter.access.index'); @endphp
                        <li>
                            <a href="{{ route('recruiter.access.index') }}"
                               class="flex items-center gap-3 px-4 py-2.5 text-sm border-l-4 transition-colors
                                      {{ $active
                                            ? 'border-purple-600 bg-purple-50 text-purple-700 font-semibold'
                                            : 'border-transparent text-gray-700 hover:bg-gray-50 hover:border-gray-300' }}">
                                <i class="fa fa-shield-halved w-4 text-center"></i>
                                Access &amp; Roles
                            </a>
                        </li>
                    @endrole

                    <li><div class="border-t border-gray-100 my-2 mx-3"></div></li>

                    <li>
                        <a href="{{ route('jobs.create') }}"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm border-l-4 border-transparent text-gray-700 hover:bg-gray-50 hover:border-gray-300 transition-colors">
                            <i class="fa fa-plus w-4 text-center"></i>
                            Post a Job
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('jobs.index') }}"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm border-l-4 border-transparent text-gray-700 hover:bg-gray-50 hover:border-gray-300 transition-colors">
                            <i class="fa fa-briefcase w-4 text-center"></i>
                            Browse Jobs
                        </a>
                    </li>

                    <li><div class="border-t border-gray-100 my-2 mx-3"></div></li>

                    <li>
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm border-l-4 border-transparent text-gray-700 hover:bg-gray-50 hover:border-gray-300 transition-colors">
                            <i class="fa fa-user w-4 text-center"></i>
                            My Profile
                        </a>
                    </li>
                </ul>

            {{-- Scheduled Interviews --}}
            @if($scheduledInterviews->isNotEmpty())
            <div class="mt-4 border-t border-gray-100 pt-3 px-3 pb-3">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2 px-1">
                    <i class="fa fa-calendar-check mr-1"></i> Upcoming Interviews
                </p>
                <ul class="space-y-1.5">
                    @foreach($scheduledInterviews as $interview)
                    @php
                        $isToday = $interview->interview_scheduled_at->isToday();
                        $isTomorrow = $interview->interview_scheduled_at->isTomorrow();
                        $dateLabel = $isToday
                            ? 'Today'
                            : ($isTomorrow ? 'Tomorrow' : $interview->interview_scheduled_at->format('D, d M'));
                        $activityUrl = route('applicants.activity.livewire', [
                            'candidate_email' => $interview->contact_email,
                            'application_id'  => $interview->id,
                        ]);
                    @endphp
                    <li>
                        <a href="{{ $activityUrl }}"
                           class="block rounded-md px-2 py-2 hover:bg-blue-50 transition-colors group">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs font-bold {{ $isToday ? 'text-green-600' : 'text-blue-600' }}">
                                    {{ $dateLabel }}
                                </span>
                                <span class="text-xs text-gray-400">
                                    {{ $interview->interview_scheduled_at->format('h:i A') }}
                                </span>
                            </div>
                            <p class="text-xs font-medium text-gray-700 truncate mt-0.5 group-hover:text-blue-700">
                                {{ $interview->full_name }}
                            </p>
                            <p class="text-xs text-gray-400 truncate">
                                {{ $interview->job?->title ?? '—' }}
                            </p>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            </nav>
        </aside>
        @endif

        {{-- ── Right column: mobile tab bar + page content ──────────────── --}}
        <div class="flex-1 min-w-0">

            {{-- Mobile tab bar (hidden on desktop) --}}
            @if($showSidebar)
            <div class="md:hidden flex overflow-x-auto gap-1 pb-2 mb-4 border-b border-gray-200">
                @foreach($sidebarLinks as $link)
                    @php $active = request()->routeIs($link['route']); @endphp
                    <a href="{{ route($link['route']) }}"
                       class="flex-shrink-0 flex flex-col items-center gap-0.5 px-3 py-2 rounded text-xs font-medium transition-colors
                              {{ $active ? 'bg-blue-100 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i class="fa {{ $link['icon'] }} text-sm"></i>
                        {{ $link['label'] }}
                    </a>
                @endforeach

                @role('Senior Recruiter')
                    @php $active = request()->routeIs('recruiter.access.index'); @endphp
                    <a href="{{ route('recruiter.access.index') }}"
                       class="flex-shrink-0 flex flex-col items-center gap-0.5 px-3 py-2 rounded text-xs font-medium transition-colors
                              {{ $active ? 'bg-purple-100 text-purple-700' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i class="fa fa-shield-halved text-sm"></i>
                        Access
                    </a>
                @endrole
            </div>
            @endif

            {{-- Page content --}}
            {{ $slot }}

        </div>

    </div>
</x-layout>
