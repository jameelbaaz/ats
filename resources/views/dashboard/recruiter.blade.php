<x-recruiter-layout>
    <section class="flex flex-col gap-6">

        {{-- Welcome bar --}}
        <div class="bg-white rounded-lg shadow-md p-6 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Welcome back, {{ $user->name }}</h2>
                <span class="inline-block mt-1 px-3 py-1 text-xs font-semibold rounded-full {{ $isSeniorRecruiter ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">
                    {{ $isSeniorRecruiter ? 'Senior Recruiter' : 'Recruiter' }}
                </span>
            </div>
            @if($user->avatar)
                <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                     class="w-14 h-14 rounded-full object-cover">
            @else
                <img src="{{ asset('storage/avatars/default-avatar.jpg') }}" alt="{{ $user->name }}"
                     class="w-14 h-14 rounded-full object-cover">
            @endif
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-lg shadow-md p-5 flex flex-col items-center">
                <span class="text-3xl font-bold text-blue-600">{{ $totalJobs }}</span>
                <span class="text-sm text-gray-500 mt-1">{{ $isSeniorRecruiter ? 'Total Jobs' : 'Your Jobs' }}</span>
            </div>
            <a href="{{ route('dashboard.recruitment') }}"
               class="bg-white rounded-lg shadow-md p-5 flex flex-col items-center hover:shadow-lg hover:bg-indigo-50 transition group">
                <span class="text-3xl font-bold text-indigo-600">{{ $totalApplicants }}</span>
                <span class="text-sm text-gray-500 mt-1 group-hover:text-indigo-600 transition">Total Applicants</span>
                <span class="mt-2 text-xs text-indigo-400 font-medium opacity-0 group-hover:opacity-100 transition">View all &rarr;</span>
            </a>
            <a href="{{ route('dashboard.recruitment') }}"
               class="bg-white rounded-lg shadow-md p-5 flex flex-col items-center hover:shadow-lg hover:bg-yellow-50 transition group">
                <span class="text-3xl font-bold text-yellow-500">{{ $inReview }}</span>
                <span class="text-sm text-gray-500 mt-1 group-hover:text-yellow-600 transition">In Review</span>
                <span class="mt-2 text-xs text-yellow-400 font-medium opacity-0 group-hover:opacity-100 transition">View all &rarr;</span>
            </a>
            <a href="{{ route('dashboard.recruitment') }}"
               class="bg-white rounded-lg shadow-md p-5 flex flex-col items-center hover:shadow-lg hover:bg-green-50 transition group">
                <span class="text-3xl font-bold text-green-600">{{ $scheduled }}</span>
                <span class="text-sm text-gray-500 mt-1 group-hover:text-green-600 transition">Interviews Scheduled</span>
                <span class="mt-2 text-xs text-green-400 font-medium opacity-0 group-hover:opacity-100 transition">View all &rarr;</span>
            </a>
        </div>

        {{-- Hiring Funnel --}}
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-gray-800 text-base flex items-center gap-2">
                        <i class="fa fa-filter text-blue-500 text-sm"></i> Hiring Funnel
                    </h3>
                    <p class="text-xs text-gray-400 mt-0.5">Applicant progression through pipeline stages</p>
                </div>
                @if($totalApplicants > 0)
                <span class="text-xs text-gray-400 bg-gray-100 px-2.5 py-1 rounded-full font-medium">
                    {{ $totalApplicants }} total
                </span>
                @endif
            </div>

            <div class="px-6 py-5">
                @if($totalApplicants === 0)
                    <p class="text-sm text-gray-400 text-center py-6">No applicants yet to display funnel data.</p>
                @else
                @php
                    $funnelStages  = array_filter($funnel, fn ($s) => $s['key'] !== 'rejected');
                    $rejectedStage = collect($funnel)->firstWhere('key', 'rejected');
                    $maxCount      = $totalApplicants ?: 1;
                    $prevCount     = null;
                @endphp

                <div class="flex flex-col lg:flex-row gap-6">

                    {{-- Funnel visual --}}
                    <div class="flex-1 flex flex-col gap-1.5">
                        @foreach($funnelStages as $stage)
                        @php
                            $widthPct = max(18, round($stage['count'] / $maxCount * 100));
                            $conversion = ($prevCount && $prevCount > 0)
                                ? round($stage['count'] / $prevCount * 100)
                                : null;
                            $prevCount = $stage['count'];
                        @endphp

                        {{-- Conversion arrow between stages --}}
                        @if(!$loop->first && $conversion !== null)
                        <div class="flex justify-center items-center gap-1.5 py-0.5">
                            <div class="h-px w-10 bg-gray-200"></div>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                  style="background:{{ $stage['bg'] }};color:{{ $stage['color'] }};border:1px solid {{ $stage['border'] }};">
                                {{ $conversion }}% proceed
                            </span>
                            <div class="h-px w-10 bg-gray-200"></div>
                        </div>
                        @endif

                        {{-- Stage bar --}}
                        <div style="width:{{ $widthPct }}%;margin-left:auto;margin-right:auto;min-width:120px;">
                            <div class="rounded-xl px-4 py-3 flex items-center justify-between gap-3 border transition-all duration-300"
                                 style="background:{{ $stage['bg'] }};border-color:{{ $stage['border'] }};">
                                <span class="text-xs font-bold truncate" style="color:{{ $stage['color'] }}">
                                    {{ $stage['label'] }}
                                </span>
                                <span class="text-lg font-extrabold shrink-0" style="color:{{ $stage['color'] }}">
                                    {{ $stage['count'] }}
                                </span>
                            </div>
                        </div>
                        @endforeach

                        {{-- Rejected (separate at bottom with divider) --}}
                        @if($rejectedStage && $rejectedStage['count'] > 0)
                        <div class="mt-3 pt-3 border-t border-dashed border-gray-200">
                            <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl border"
                                 style="background:{{ $rejectedStage['bg'] }};border-color:{{ $rejectedStage['border'] }};">
                                <i class="fa fa-ban text-xs" style="color:{{ $rejectedStage['color'] }}"></i>
                                <span class="text-xs font-bold flex-1" style="color:{{ $rejectedStage['color'] }}">
                                    Not Selected / Rejected
                                </span>
                                <span class="text-lg font-extrabold" style="color:{{ $rejectedStage['color'] }}">
                                    {{ $rejectedStage['count'] }}
                                </span>
                            </div>
                        </div>
                        @endif
                    </div>

                    {{-- Right: conversion metrics --}}
                    <div class="lg:w-52 shrink-0 flex flex-col gap-2">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Stage Breakdown</p>
                        @foreach($funnel as $stage)
                        @php
                            $pct = $totalApplicants > 0 ? round($stage['count'] / $totalApplicants * 100) : 0;
                        @endphp
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background:{{ $stage['color'] }}"></span>
                            <span class="text-xs text-gray-600 flex-1">{{ $stage['label'] }}</span>
                            <span class="text-xs font-bold" style="color:{{ $stage['color'] }}">{{ $stage['count'] }}</span>
                            <span class="text-[10px] text-gray-400 w-8 text-right">{{ $pct }}%</span>
                        </div>
                        {{-- Mini bar --}}
                        <div class="h-1 rounded-full bg-gray-100 -mt-1 mb-0.5">
                            <div class="h-full rounded-full transition-all"
                                 style="width:{{ $pct }}%;background:{{ $stage['color'] }};opacity:.7;"></div>
                        </div>
                        @endforeach

                        @if($totalApplicants > 0 && $selected > 0)
                        <div class="mt-3 pt-3 border-t border-gray-100">
                            <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mb-1">Hire Rate</p>
                            <p class="text-2xl font-extrabold text-emerald-600">
                                {{ round($selected / $totalApplicants * 100) }}%
                            </p>
                            <p class="text-[11px] text-gray-400">{{ $selected }} hired of {{ $totalApplicants }} applied</p>
                        </div>
                        @endif
                    </div>

                </div>
                @endif
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-700 mb-4">Quick Actions</h3>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('jobs.create') }}"
                   class="inline-flex items-center gap-2 bg-yellow-500 hover:bg-yellow-600 text-black font-semibold px-4 py-2 rounded">
                    <i class="fa fa-plus"></i> Post a Job
                </a>

                <a href="{{ route('dashboard.recruitment') }}"
                   class="inline-flex items-center gap-2 bg-slate-700 hover:bg-slate-800 text-white px-4 py-2 rounded">
                    <i class="fa fa-users"></i> All Applicants
                </a>

                 <a href="{{ route('applicants.activity.livewire') }}"
                   class="inline-flex items-center gap-2 bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-2 rounded">
                    <i class="fa fa-chart-line"></i> Activity Board
                </a>

                <a href="{{ route('applicants.pipeline.livewire') }}"
                   class="inline-flex items-center gap-2 bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                    <i class="fa fa-columns"></i> Pipeline
                </a>
               
             
                <a href="{{ route('jobs.index') }}"
                   class="inline-flex items-center gap-2 bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded">
                    <i class="fa fa-briefcase"></i> Browse Jobs
                </a>
                @if($isSeniorRecruiter)
                <a href="{{ route('roles.index') }}"
                   class="inline-flex items-center gap-2 bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded">
                    <i class="fa fa-shield-halved"></i> Manage Roles
                </a>
                @endif
            </div>
        </div>

        {{-- Recent Applicants --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-700">Recent Applicants</h3>
                <a href="{{ route('dashboard.recruitment') }}" class="text-sm text-blue-600 hover:underline">View all</a>
            </div>

            @if($recentApplicants->isEmpty())
                <p class="text-gray-500 text-sm">No applicants yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b text-gray-500 text-xs uppercase">
                                <th class="pb-2 pr-4">Name</th>
                                <th class="pb-2 pr-4">Job</th>
                                <th class="pb-2 pr-4">Status</th>
                                <th class="pb-2">Applied</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentApplicants as $applicant)
                            <tr class="border-b last:border-0 hover:bg-gray-50">
                                <td class="py-3 pr-4 font-medium text-gray-800">
                                    <a href="{{ route('applicants.show', $applicant) }}" class="hover:text-blue-600">
                                        {{ $applicant->full_name }}
                                    </a>
                                </td>
                                <td class="py-3 pr-4 text-gray-600">{{ $applicant->job?->title ?? '—' }}</td>
                                <td class="py-3 pr-4">
                                    @php
                                        $statusMap = [
                                            'in_review'            => ['label' => 'In Review',   'class' => 'bg-yellow-100 text-yellow-700'],
                                            'scheduled_interview'  => ['label' => 'Interview',    'class' => 'bg-green-100 text-green-700'],
                                            'selected'             => ['label' => 'Selected',     'class' => 'bg-blue-100 text-blue-700'],
                                            'not_selected'         => ['label' => 'Not Selected', 'class' => 'bg-red-100 text-red-700'],
                                        ];
                                        $s = $statusMap[$applicant->status] ?? ['label' => ucfirst($applicant->status ?? 'New'), 'class' => 'bg-gray-100 text-gray-600'];
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $s['class'] }}">
                                        {{ $s['label'] }}
                                    </span>
                                </td>
                                <td class="py-3 text-gray-500">{{ $applicant->created_at->diffForHumans() }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </section>

    <x-bottom-banner />
</x-recruiter-layout>
